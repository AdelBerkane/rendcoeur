<?php

namespace Services;

/**
 * Transforme un lien YouTube ou Vimeo en adresse d'intégration.
 * N'importe quel autre lien est refusé (null) : on ne met jamais une URL libre dans une iframe.
 */
final class VideoEmbed
{
    /**
     * @return array{provider: string, id: string, embed: string, watch: string}|null
     */
    public static function fromUrl(?string $url): ?array
    {
        if ($url === null || trim($url) === '') {
            return null;
        }

        $parts = parse_url(trim($url));
        $host = strtolower(preg_replace('/^(www\.|m\.)/', '', $parts['host'] ?? ''));
        $path = $parts['path'] ?? '';
        parse_str($parts['query'] ?? '', $query);

        $id = null;
        if (in_array($host, ['youtube.com', 'youtube-nocookie.com'], true)) {
            $id = $path === '/watch'
                ? ($query['v'] ?? null)
                : (preg_match('#^/(embed|shorts|live)/([^/]+)#', $path, $m) ? $m[2] : null);
        } elseif ($host === 'youtu.be') {
            $id = trim($path, '/');
        }

        if (is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) {
            return [
                'provider' => 'YouTube',
                'id'       => $id,
                'embed'    => 'https://www.youtube-nocookie.com/embed/' . $id . '?autoplay=1&rel=0',
                'watch'    => 'https://www.youtube.com/watch?v=' . $id,
            ];
        }

        if (in_array($host, ['vimeo.com', 'player.vimeo.com'], true)
            && preg_match('#/(?:video/)?(\d{6,12})(?:/([0-9a-f]{6,20}))?#', $path, $m)) {
            $hash = isset($m[2]) ? '&h=' . $m[2] : '';
            return [
                'provider' => 'Vimeo',
                'id'       => $m[1],
                'embed'    => 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1&dnt=1' . $hash,
                'watch'    => 'https://vimeo.com/' . $m[1] . (isset($m[2]) ? '/' . $m[2] : ''),
            ];
        }

        return null;
    }
}
