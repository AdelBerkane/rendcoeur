<?php
/**
 * Page principale. Chaque section est un partiel qui ne dépend que de ses propres données.
 * Les données arrivent déjà dans la langue de la page (anglais vide → français).
 *
 * @var array $hero
 * @var array $about
 * @var array $projects
 * @var array|null $video  null = pas de vidéo pour cette langue (section, menu et ancre #video absents)
 * @var array $contact
 */

$aboutTitle = trim((string) ($about['title'] ?? '')) ?: t('about.title');
$hasAbout   = trim((string) ($about['text'] ?? '')) !== '';
$hasVideo   = $video !== null;

// Sections affichées, dans l'ordre : ancre => libellé.
$sections = array_filter([
    'apropos' => $hasAbout ? $aboutTitle : null,
    'projets' => $projects ? t('projects.title') : null,
    'video'   => $hasVideo ? t('video.title') : null,
    'contact' => t('contact.title'),
]);
$shared['nav'] = $sections;

require __DIR__ . '/partials/hero.php';

if ($hasAbout) {
    require __DIR__ . '/partials/about.php';
}
if ($projects) {
    require __DIR__ . '/partials/projects-accordion.php';
}
if ($hasVideo) {
    require __DIR__ . '/partials/video.php';
}
require __DIR__ . '/partials/contact.php';
