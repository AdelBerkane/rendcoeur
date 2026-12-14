<?php

namespace Core;

final class View
{
    /**
     * Rend views/<name>.php dans views/layout.php.
     * Les clés de $data deviennent des variables dans la vue. La vue peut remplir
     * $shared (ex. la navigation) : ces valeurs sont transmises au layout.
     */
    public static function render(string $name, array $data = [], string $layout = 'layout'): void
    {
        require_once __DIR__ . '/../views/helpers.php';

        [$content, $shared] = self::capture($name, $data);
        [$page] = self::capture($layout, ['content' => $content] + $shared + $data);
        echo $page;
    }

    /** Rend views/<name>.php seul, sans layout, et renvoie le HTML (ex. un élément de /edit en JSON). */
    public static function fetch(string $name, array $data = []): string
    {
        require_once __DIR__ . '/../views/helpers.php';

        return self::capture($name, $data)[0];
    }

    /** @return array{0: string, 1: array} */
    private static function capture(string $__view, array $__data): array
    {
        extract($__data, EXTR_SKIP);
        $shared = [];
        ob_start();
        require __DIR__ . '/../views/' . $__view . '.php';
        return [(string) ob_get_clean(), $shared];
    }
}
