<?php

/**
 * Petites fonctions d'affichage partagées par les vues.
 */

/** Échappe pour le HTML. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Chaîne d'interface dans la langue de la page (lang/<code>.php), {nom} remplacés par $vars.
 * $lang force une autre langue (ex. le libellé du sélecteur de langue).
 */
function t(string $key, array $vars = [], ?string $lang = null): string
{
    return \Core\Lang::t($key, $vars, $lang);
}

/** Chemin → URL absolue (liens hreflang). Hôte de forme invalide → le chemin seul. */
function absolute_url(string $path): string
{
    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    if (!preg_match('/^[a-z0-9.-]+(:\d{1,5})?$/i', $host)) {
        return $path;
    }
    return (\Core\Session::isHttps() ? 'https' : 'http') . '://' . strtolower($host) . $path;
}

/** Texte brut avec retours à la ligne : paragraphes sur ligne vide, <br> sinon. */
function paragraphs(?string $text): string
{
    $text = trim(str_replace("\r\n", "\n", (string) $text));
    if ($text === '') {
        return '';
    }
    $html = '';
    foreach (preg_split("/\n{2,}/", $text) as $para) {
        $html .= '<p>' . nl2br(e(trim($para)), false) . '</p>';
    }
    return $html;
}

/**
 * Texte d'une ligne dont une partie est surlignée : la première paire de crochets devient
 * <span class="mark">…</span>. « Rend[coeur0420] » → Rend<span class="mark">coeur0420</span>.
 * Sans crochets, le texte s'affiche tel quel. Le texte est échappé avant (les crochets ne sont pas touchés par e()).
 */
function marked(?string $text): string
{
    $html = e($text);
    return preg_replace('/\[([^\[\]]+)\]/u', '<span class="mark">$1</span>', $html, 1) ?? $html;
}

/** Chemin relatif à la racine web → URL absolue encodée. */
function asset_url(string $path): string
{
    return '/' . implode('/', array_map('rawurlencode', explode('/', ltrim($path, '/'))));
}

/** URL versionnée par date de modification, pour le cache des CSS/JS. */
function versioned(string $path): string
{
    $file = ROOT . '/' . ltrim($path, '/');
    return asset_url($path) . (is_file($file) ? '?v=' . filemtime($file) : '');
}

/** Largeur / hauteur réelle de l'image, ou null si illisible. */
function image_ratio(string $path): ?float
{
    $size = @getimagesize(ROOT . '/' . ltrim($path, '/'));
    return $size && $size[1] > 0 ? round($size[0] / $size[1], 4) : null;
}

/**
 * <img> responsive : width/height réels (pas de saut de mise en page), srcset avec la copie
 * « -800 » si elle existe, chargement différé par défaut.
 */
function responsive_img(string $path, ?string $alt, string $sizes, array $attrs = []): string
{
    $file = ROOT . '/' . ltrim($path, '/');
    $size = @getimagesize($file);

    $attrs += ['loading' => 'lazy', 'decoding' => 'async'];
    $attrs['src'] = asset_url($path);
    $attrs['alt'] = $alt ?? '';

    if ($size) {
        [$attrs['width'], $attrs['height']] = $size;

        $small = preg_replace('/(\.[a-z0-9]+)$/i', '-800$1', $path);
        $smallSize = $small !== $path ? @getimagesize(ROOT . '/' . ltrim($small, '/')) : false;
        if ($smallSize) {
            $attrs['srcset'] = asset_url($small) . ' ' . $smallSize[0] . 'w, ' . $attrs['src'] . ' ' . $size[0] . 'w';
            $attrs['sizes'] = $sizes;
        }
    }

    $html = '<img';
    foreach ($attrs as $name => $value) {
        if ($value !== null && $value !== false) {
            $html .= ' ' . $name . '="' . e((string) $value) . '"';
        }
    }
    return $html . '>';
}

/**
 * Réseaux sociaux du pied de page (config/social.php, lu une seule fois), dans l'ordre du fichier.
 * Ne garde que les URL http(s) valides qui ont une icône (social_icon()).
 *
 * @return array<string, string> réseau => URL
 */
function social_links(): array
{
    static $links = null;
    if ($links !== null) {
        return $links;
    }

    $links = [];
    foreach (require ROOT . '/config/social.php' as $network => $url) {
        $url = trim((string) $url);
        if (
            $url !== ''
            && filter_var($url, FILTER_VALIDATE_URL)
            && preg_match('#^https?://#i', $url)
            && social_icon((string) $network) !== ''
        ) {
            $links[(string) $network] = $url;
        }
    }
    return $links;
}

/**
 * Icône SVG en ligne d'un réseau social (rien n'est chargé depuis la plateforme), '' si inconnue.
 * Nouveau réseau : une clé dans config/social.php, son tracé ici, 'social.<réseau>' dans lang/*.php.
 */
function social_icon(string $network): string
{
    $paths = [
        'instagram' => '<rect x="2" y="2" width="20" height="20" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17.5 6.5h.01"/>',
        'facebook'  => '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>',
        'linkedin'  => '<path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-4 0v7h-4v-7a6 6 0 0 1 6-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/>',
    ];
    if (!isset($paths[$network])) {
        return '';
    }
    return '<svg class="social__icon" aria-hidden="true" focusable="false" width="22" height="22" viewBox="0 0 24 24"'
        . ' fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
        . $paths[$network] . '</svg>';
}
