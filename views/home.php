<?php
/**
 * Page principale. Chaque section est un partiel qui ne dépend que de ses propres données.
 * Les données arrivent déjà dans la langue de la page (anglais vide → français).
 *
 * @var array $hero
 * @var array $about
 * @var array $projects
 * @var array $video
 * @var array $contact
 */

$aboutTitle = trim((string) ($about['title'] ?? '')) ?: t('about.title');
$hasAbout   = trim((string) ($about['text'] ?? '')) !== '';
$hasVideo   = $video['embed'] !== null;

// Sections affichées, dans l'ordre : ancre => libellé. Numérotées 01, 02… à l'affichage.
$sections = array_filter([
    'apropos' => $hasAbout ? $aboutTitle : null,
    'projets' => $projects ? t('projects.title') : null,
    'video'   => $hasVideo ? t('video.title') : null,
    'contact' => t('contact.title'),
]);
$shared['nav'] = $sections;

$number = fn(string $id): string => sprintf('%02d', array_search($id, array_keys($sections), true) + 1);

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
