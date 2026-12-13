<?php
/**
 * Page principale. Chaque section est un partiel qui ne dépend que de ses propres données.
 *
 * @var array $hero
 * @var array $about
 * @var array $projects
 * @var array $video
 * @var array $contact
 * @var string|null $projectsPartial  'projects' (défaut) ou 'projects-accordion'
 */

$projectsPartial = ($projectsPartial ?? null) === 'projects-accordion' ? 'projects-accordion' : 'projects';

$aboutTitle = trim((string) ($about['title'] ?? '')) ?: 'À propos';
$hasAbout   = trim((string) ($about['text'] ?? '')) !== '';
$hasVideo   = $video['embed'] !== null || $video['file_path'] !== null;

// Sections affichées, dans l'ordre : ancre => libellé. Numérotées 01, 02… à l'affichage.
$sections = array_filter([
    'apropos' => $hasAbout ? $aboutTitle : null,
    'projets' => $projects ? 'Projets' : null,
    'video'   => $hasVideo ? 'Vidéo' : null,
    'contact' => 'Contact',
]);
$shared['nav'] = $sections;

$number = fn(string $id): string => sprintf('%02d', array_search($id, array_keys($sections), true) + 1);

require __DIR__ . '/partials/hero.php';

if ($hasAbout) {
    require __DIR__ . '/partials/about.php';
}
if ($projects) {
    require __DIR__ . '/partials/' . $projectsPartial . '.php';
}
if ($hasVideo) {
    require __DIR__ . '/partials/video.php';
}
require __DIR__ . '/partials/contact.php';
