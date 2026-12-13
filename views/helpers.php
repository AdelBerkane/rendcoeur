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
