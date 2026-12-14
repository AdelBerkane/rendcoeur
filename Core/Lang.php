<?php

namespace Core;

/**
 * Langue du site public : français (défaut, /) ou anglais (/en).
 * Seule l'URL décide de la langue, jamais l'en-tête Accept-Language.
 * Les chaînes d'interface sont dans lang/<code>.php (voir t() dans views/helpers.php).
 * La page d'édition, la connexion et l'OTP restent en français.
 */
final class Lang
{
    public const SUPPORTED = ['fr', 'en'];
    public const DEFAULT = 'fr';

    private static string $current = self::DEFAULT;

    /** Chemin de la page courante sans préfixe de langue, ex. '/'. */
    private static string $path = '/';

    /** @var array<string, array<string, string>> */
    private static array $strings = [];

    public static function set(string $lang, string $path = '/'): void
    {
        self::$current = self::valid($lang);
        self::$path = '/' . ltrim($path, '/');
    }

    public static function get(): string
    {
        return self::$current;
    }

    public static function path(): string
    {
        return self::$path;
    }

    /** Liste blanche : $lang s'il est pris en charge, sinon la langue par défaut. */
    public static function valid(string $lang): string
    {
        return in_array($lang, self::SUPPORTED, true) ? $lang : self::DEFAULT;
    }

    /** L'autre langue que celle de la page. */
    public static function other(): string
    {
        foreach (self::SUPPORTED as $lang) {
            if ($lang !== self::$current) {
                return $lang;
            }
        }
        return self::DEFAULT;
    }

    /** Langue d'un chemin d'URL : /en et /en/… → en, tout le reste → fr. */
    public static function fromPath(string $path): string
    {
        foreach (self::SUPPORTED as $lang) {
            if ($lang !== self::DEFAULT && ($path === '/' . $lang || str_starts_with($path, '/' . $lang . '/'))) {
                return $lang;
            }
        }
        return self::DEFAULT;
    }

    /** Chemin dans la langue demandée (par défaut celle de la page) : '/' → '/en', '/x' → '/en/x'. */
    public static function url(string $path = '/', ?string $lang = null): string
    {
        $lang = self::valid($lang ?? self::$current);
        $path = '/' . ltrim($path, '/');

        if ($lang === self::DEFAULT) {
            return $path;
        }
        return '/' . $lang . ($path === '/' ? '' : $path);
    }

    /** La même page dans la langue $lang (par défaut l'autre langue) : sélecteur de langue, liens hreflang. */
    public static function alternate(?string $lang = null): string
    {
        return self::url(self::$path, $lang ?? self::other());
    }

    /**
     * Chaîne d'interface. Clé absente en anglais → français ; absente partout → la clé elle-même,
     * pour qu'elle se voie pendant le développement.
     */
    public static function t(string $key, array $vars = [], ?string $lang = null): string
    {
        $lang = self::valid($lang ?? self::$current);
        $text = self::strings($lang)[$key] ?? self::strings(self::DEFAULT)[$key] ?? $key;

        if ($vars) {
            $text = str_replace(
                array_map(fn($name) => '{' . $name . '}', array_keys($vars)),
                array_map('strval', array_values($vars)),
                $text
            );
        }
        return $text;
    }

    /** @return array<string, string> */
    private static function strings(string $lang): array
    {
        return self::$strings[$lang] ??= require dirname(__DIR__) . '/lang/' . $lang . '.php';
    }
}
