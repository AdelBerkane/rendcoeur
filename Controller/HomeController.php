<?php

namespace Controller;

use Core\View;
use Services\ContactService;
use Services\VideoEmbed;

/**
 * Page principale (/), publique et en lecture seule.
 *
 * CONTENU EN DUR (étape statique) : chaque section a sa propre méthode qui renvoie
 * des tableaux de la même forme que les lignes d'un modèle. Le passage à la base
 * ne changera que ces méthodes (appels aux modèles), pas les vues.
 * Tout ce qui est marqué PLACEHOLDER est à remplacer.
 */
final class HomeController
{
    public function index(): void
    {
        View::render('home', $this->pageData());
    }

    /** Variante de la page : projets en accordéon de bandes (à comparer avec /). */
    public function accordion(): void
    {
        View::render('home', ['projectsPartial' => 'projects-accordion'] + $this->pageData());
    }

    private function pageData(): array
    {
        $projects = array_map(function (array $project): array {
            $project['images'] = $this->existingImages($project['images']);
            return $project;
        }, $this->projects());

        $hero = $this->hero();
        if ($hero['image_path'] !== null && !$this->fileExists($hero['image_path'])) {
            $hero['image_path'] = null;
        }

        $video = $this->video();
        $video['embed'] = VideoEmbed::fromUrl($video['embed_url']);
        foreach (['file_path', 'poster_path'] as $key) {
            if ($video[$key] !== null && !$this->fileExists($video[$key])) {
                $video[$key] = null;
            }
        }

        return [
            'hero'     => $hero,
            'about'    => $this->about(),
            'projects' => $projects,
            'video'    => $video,
            'contact'  => ContactService::formState(),
        ];
    }

    /** En-tête de page : phrase d'accroche et image principale. */
    private function hero(): array
    {
        return [
            'tagline'    => 'Fresques, collages, linogravure et broderie, entre tentacules et calligraphie.', // PLACEHOLDER
            'image_path' => 'assets/img/img-7171.jpg',
            'image_alt'  => 'L’artiste accroupie devant sa fresque murale jaune : une main de Fatma entourée de tentacules.',
            'caption'    => 'Fresque, 2,9 × 2,3 m', // PLACEHOLDER
        ];
    }

    /** Texte libre (présentation). Le titre sert d'intitulé de section ; vide = « À propos ». */
    private function about(): array
    {
        return [
            'title' => 'À propos',
            // PLACEHOLDER : texte provisoire, à remplacer par la présentation de l'artiste.
            'text'  => "Rendcoeur dessine des corps qui débordent : des tentacules qui s’enroulent autour d’une main, d’un œil, d’une lettre. Son travail circule entre la rue, l’atelier et le vêtement.\n\nChaque pièce commence à l’encre, en noir et blanc, avant d’être envahie par la couleur.",
        ];
    }

    /**
     * Projets, dans l'ordre d'affichage (position croissante).
     * title et text peuvent être null : la vue n'affiche alors pas l'élément.
     * La première image est l'image principale, les suivantes sont les vignettes.
     */
    private function projects(): array
    {
        return [
            [
                'id'       => 1,
                'position' => 1,
                'title'    => 'Titre provisoire 1', // PLACEHOLDER
                'text'     => 'Une main de Fatma géante peinte sur un mur jaune couvert de petits visages, de l’esquisse cotée au mur terminé.', // PLACEHOLDER
                'images'   => [
                    ['path' => 'assets/img/img-5322.jpg', 'alt' => 'Fresque jaune sur une terrasse : une main de Fatma cernée de bleu, entourée de tentacules multicolores.'],
                    ['path' => 'assets/img/img-7051.jpg', 'alt' => 'Détail de la fresque : un tentacule en mosaïque de couleurs autour d’un œil.'],
                    ['path' => 'assets/img/img-6040.jpg', 'alt' => 'Esquisse superposée au mur avant peinture, avec les dimensions : 2,9 m sur 2,3 m.'],
                    ['path' => 'assets/img/img-6023.jpg', 'alt' => 'Étude de la main de Fatma ornée de motifs bleus, posée sur un mur de cubes colorés.'],
                ],
            ],
            [
                'id'       => 2,
                'position' => 2,
                'title'    => 'Titre provisoire 2', // PLACEHOLDER
                'text'     => "Un collage posé rue des Trois Mages : un visage à l’œil unique, une calligraphie arabe et des tentacules rouges.\n\nD’abord peint sur carton, puis reporté au mur.", // PLACEHOLDER
                'images'   => [
                    ['path' => 'assets/img/img-6234.jpg', 'alt' => 'Collage de rue : visage à l’œil unique et calligraphie arabe bleue sur un mur couvert de graffitis, une personne en sweat bleu devant.'],
                    ['path' => 'assets/img/8c16a22c-29fa-4cc7-8a74-33b533916d10.jpg', 'alt' => 'Version peinte sur carton : main à l’œil, calligraphie et tentacules rouges, entourés de traits blancs et bleus.'],
                    ['path' => 'assets/img/img-6151.jpg', 'alt' => 'Le collage de nuit, en cours de pose, une échelle contre le mur.'],
                    ['path' => 'assets/img/img-5735.jpg', 'alt' => 'Le collage de nuit, une personne en sweat à capuche bleu devant.'],
                ],
            ],
            [
                'id'       => 3,
                'position' => 3,
                'title'    => 'Titre provisoire 3', // PLACEHOLDER
                'text'     => 'Des tentacules entrelacés en masque symétrique, déclinés sur papier, en découpe et en numérique.', // PLACEHOLDER
                'images'   => [
                    ['path' => 'assets/img/img-8962.jpg', 'alt' => 'Dessin numérique : tentacules multicolores entrelacés autour d’un cœur blanc portant le mot « Trinity », sur fond de traits colorés.'],
                    ['path' => 'assets/img/img-8019.jpg', 'alt' => 'Découpe peinte de tentacules bleus, orange et verts accrochée sur un mur blanc.'],
                    ['path' => 'assets/img/img-8270.jpg', 'alt' => 'La même découpe posée sur une surface tressée violette.'],
                    ['path' => 'assets/img/img-8269.jpg', 'alt' => 'La même découpe posée sur un tissu damassé rouge, dans un rayon de soleil.'],
                    ['path' => 'assets/img/img-5309.png', 'alt' => 'Version numérique en cœur : tentacules verts, bleus et orange au-dessus de deux formes blanches.'],
                    ['path' => 'assets/img/img-5308.png', 'alt' => 'Variante colorée du même cœur de tentacules, violet, orange et bleu.'],
                ],
            ],
            [
                'id'       => 4,
                'position' => 4,
                'title'    => 'Titre provisoire 4', // PLACEHOLDER
                'text'     => 'Linogravures tirées sur des pages de livres et sur papier jaune, dans le désordre de l’atelier.', // PLACEHOLDER
                'images'   => [
                    ['path' => 'assets/img/img-5318.jpg', 'alt' => 'Tirages de linogravures noirs et jaunes étalés sur un établi taché de peinture.'],
                    ['path' => 'assets/img/4477452a-29ed-4bd9-989e-160d4a34266f.jpg', 'alt' => 'Tirages sur pages de livre et papier jaune à côté de la plaque de linoléum gravée.'],
                    ['path' => 'assets/img/img-1373.jpg', 'alt' => 'Gros plan d’un dessin à l’encre : un visage aux longs tentacules, éclaboussé de taches brunes.'],
                ],
            ],
            [
                'id'       => 5,
                'position' => 5,
                'title'    => 'Titre provisoire 5', // PLACEHOLDER
                'text'     => 'Un visage jaune à trois yeux qui pleure des tentacules bleus, peint sur carton découpé.', // PLACEHOLDER
                'images'   => [
                    ['path' => 'assets/img/img-7977.jpg', 'alt' => 'Visage jaune en carton découpé, trois yeux, larmes en tentacules bleus et bouche ouverte, posé sur un carrelage.'],
                    ['path' => 'assets/img/img-8417.jpg', 'alt' => 'Dessin : une figure accroupie tient une tête jaune à trois yeux, signé « RendcoeuR 0420 ».'],
                ],
            ],
            [
                'id'       => 6,
                'position' => 6,
                'title'    => 'Titre provisoire 6', // PLACEHOLDER
                'text'     => 'Un motif peint en blanc sur une vitre, qui change avec ce qui s’y reflète.', // PLACEHOLDER
                'images'   => [
                    ['path' => 'assets/img/img-6841.jpg', 'alt' => 'Motif blanc peint sur une vitre où se reflètent un arbre et le ciel bleu.'],
                    ['path' => 'assets/img/img-6839.jpg', 'alt' => 'Le même motif sur la vitre, de nuit, avec le reflet d’une personne masquée qui photographie.'],
                ],
            ],
            [
                'id'       => 7,
                'position' => 7,
                'title'    => 'Titre provisoire 7', // PLACEHOLDER
                'text'     => 'Dessins numériques : mains, billets, calligraphie et créatures.', // PLACEHOLDER
                'images'   => [
                    ['path' => 'assets/img/img-5306.jpg', 'alt' => 'Peinture numérique : deux mains aux couleurs de l’arc-en-ciel, des billets qui volent et une calligraphie orange et bleue sur fond vert.'],
                    ['path' => 'assets/img/img-0361.jpg', 'alt' => 'Pieuvre verte à l’œil unique, ses tentacules noués en cercle.'],
                    ['path' => 'assets/img/img-8372.png', 'alt' => 'Deux formes calligraphiques rouges symétriques, ponctuées de bleu.'],
                ],
            ],
            [
                'id'       => 8,
                'position' => 8,
                'title'    => 'Titre provisoire 8', // PLACEHOLDER
                'text'     => 'Collages : photographies découpées et tentacules autour d’une silhouette.', // PLACEHOLDER
                'images'   => [
                    ['path' => 'assets/img/d5bf0df9-6213-48e4-82b0-a0b86c03d4aa.jpg', 'alt' => 'Collage : une silhouette à tête argentée entourée de tentacules gris, sur papier moucheté de rouge.'],
                    ['path' => 'assets/img/img-6747.jpg', 'alt' => 'Trois photographies de structures métalliques assemblées en collage sur une table couverte de peinture.'],
                ],
            ],
            [
                // Exemple sans titre : la vue n'affiche pas de titre.
                'id'       => 9,
                'position' => 9,
                'title'    => null,
                'text'     => 'Casquette brodée : une calligraphie en fil rouge et bleu.', // PLACEHOLDER
                'images'   => [
                    ['path' => 'assets/img/db3b8575-d6a8-438f-9799-7831be224db8.jpg', 'alt' => 'Casquette beige brodée d’une calligraphie arabe rouge et bleue.'],
                ],
            ],
        ];
    }

    /**
     * Vidéo : un lien YouTube/Vimeo (recommandé) et/ou un fichier local.
     * Si embed_url est valide, il est utilisé ; sinon le fichier local ; sinon la section est masquée.
     */
    private function video(): array
    {
        return [
            'title'       => null,
            'embed_url'   => 'https://www.youtube.com/watch?v=XXXXXXXXXXX', // PLACEHOLDER : identifiant de vidéo factice
            'file_path'   => null,          // ex. 'uploads/video.mp4'
            'poster_path' => 'assets/img/img-6151.jpg',
            'caption'     => 'Pose d’un collage, rue des Trois Mages.', // PLACEHOLDER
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
