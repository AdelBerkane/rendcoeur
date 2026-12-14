<?php

declare(strict_types=1);

namespace Services;

/**
 * Fichiers des images envoyées depuis la page d'édition (dossier uploads/).
 *
 * - JPEG, PNG et WebP seulement, reconnus au contenu (finfo + getimagesize), jamais au nom. Pas de SVG.
 * - Taille max = min(8 Mo, upload_max_filesize, post_max_size).
 * - Stockés sous uploads/<32 hex>.<ext>.
 * - deleteFile() refuse tout ce qui n'est pas dans uploads/ (les images d'origine de assets/img/
 *   ne sont jamais supprimées du disque).
 */
final class ImageUploadService
{
    public const DIR = 'uploads';
    private const MAX_BYTES = 8 * 1024 * 1024;

    /** Type MIME détecté → extension stockée. */
    private const TYPES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    /** Taille maximale d'un fichier, en octets. */
    public static function maxBytes(): int
    {
        return min(
            self::MAX_BYTES,
            self::iniBytes((string) ini_get('upload_max_filesize')) ?: PHP_INT_MAX,
            self::iniBytes((string) ini_get('post_max_size')) ?: PHP_INT_MAX
        );
    }

    /** « 8 Mo », pour les messages. */
    public static function maxLabel(): string
    {
        $mb = self::maxBytes() / 1048576;
        return (floor($mb) == $mb ? (string) (int) $mb : number_format($mb, 1, ',', '')) . ' Mo';
    }

    /** Valeur d'ini (ex. « 12M ») → octets. 0 = pas de limite. */
    public static function iniBytes(string $value): int
    {
        $value = trim($value);
        if ($value === '' || !preg_match('/^(\d+)\s*([kmg]?)$/i', $value, $m)) {
            return 0;
        }
        return (int) $m[1] * match (strtolower($m[2])) {
            'g'     => 1073741824,
            'm'     => 1048576,
            'k'     => 1024,
            default => 1,
        };
    }

    /**
     * Lit un fichier envoyé dans $_FILES. Champ simple : $files[$name] ; tableau : $files[$name][...][$key].
     *
     * @return array{name: string, tmp_name: string, error: int, size: int}|null null = aucun fichier choisi
     */
    public static function fromFiles(array $files, string $name, ?string $key = null): ?array
    {
        $entry = $files[$name] ?? null;
        if (!is_array($entry)) {
            return null;
        }
        $pick = static function (string $part) use ($entry, $key): mixed {
            $value = $entry[$part] ?? null;
            return $key === null ? $value : (is_array($value) ? ($value[$key] ?? null) : null);
        };

        $error = $pick('error');
        if (!is_int($error) || $error === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        return [
            'name'     => (string) $pick('name'),
            'tmp_name' => (string) $pick('tmp_name'),
            'error'    => $error,
            'size'     => (int) $pick('size'),
        ];
    }

    /** Message d'erreur en français, ou null si le fichier est accepté. Ne touche pas au disque. */
    public static function error(array $file): ?string
    {
        $tooBig = 'Image trop lourde : ' . self::maxLabel() . ' au maximum.';

        switch ($file['error']) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return $tooBig;
            case UPLOAD_ERR_PARTIAL:
                return 'L’envoi du fichier a été interrompu. Réessayez.';
            default:
                error_log('[upload] erreur PHP ' . $file['error']);
                return 'Le fichier n’a pas pu être reçu (problème technique).';
        }

        if ($file['size'] <= 0 || !is_uploaded_file($file['tmp_name'])) {
            return 'Le fichier n’a pas pu être reçu (problème technique).';
        }
        if ($file['size'] > self::maxBytes()) {
            return $tooBig;
        }
        if (self::detect($file['tmp_name']) === null) {
            return 'Format non accepté : JPEG, PNG ou WebP uniquement.';
        }
        return null;
    }

    /**
     * Déplace un fichier déjà validé (error() === null) vers uploads/.
     *
     * @return string chemin relatif à la racine web, ex. uploads/<32 hex>.jpg
     * @throws \RuntimeException
     */
    public static function store(array $file): string
    {
        $ext = self::detect($file['tmp_name']);
        if ($ext === null) {
            throw new \RuntimeException('Fichier image non valide.');
        }

        $dir = ROOT . '/' . self::DIR;
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new \RuntimeException('Dossier uploads/ impossible à créer.');
        }

        $path = self::DIR . '/' . bin2hex(random_bytes(16)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], ROOT . '/' . $path)) {
            throw new \RuntimeException('Impossible de déplacer le fichier envoyé vers ' . $path . '.');
        }
        @chmod(ROOT . '/' . $path, 0644);
        return $path;
    }

    /**
     * Supprime un fichier de uploads/. Tout autre chemin (assets/img/…) est refusé : false.
     * Ne vérifie pas l'usage en base : appeler ImageModel::pathInUse() avant (après commit).
     */
    public static function deleteFile(string $path): bool
    {
        if (!preg_match('#^' . self::DIR . '/[a-f0-9]{32}\.(jpg|png|webp)$#', $path)) {
            return false;
        }
        $file = ROOT . '/' . $path;
        $dir = realpath(ROOT . '/' . self::DIR);
        $real = realpath($file);
        if ($dir === false || $real === false || dirname($real) !== $dir) {
            return false;
        }
        if (!unlink($real)) {
            error_log('[upload] suppression impossible : ' . $path);
            return false;
        }
        return true;
    }

    /** Le fichier d'une image existe-t-il sur le disque ? */
    public static function exists(?string $path): bool
    {
        return $path !== null && $path !== '' && !str_contains($path, '..') && is_file(ROOT . '/' . ltrim($path, '/'));
    }

    /** Extension d'après le contenu (finfo + getimagesize doivent être d'accord), sinon null. */
    private static function detect(string $tmp): ?string
    {
        if ($tmp === '' || !is_file($tmp)) {
            return null;
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $size = @getimagesize($tmp);
        if (!is_string($mime) || !isset(self::TYPES[$mime]) || $size === false || ($size['mime'] ?? '') !== $mime) {
            return null;
        }
        if ($size[0] < 1 || $size[1] < 1) {
            return null;
        }
        return self::TYPES[$mime];
    }
}
