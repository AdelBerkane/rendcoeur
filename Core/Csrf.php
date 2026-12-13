<?php

namespace Core;

/**
 * Un jeton CSRF par session, comparé avec hash_equals.
 */
final class Csrf
{
    private const KEY = 'csrf_token';

    public static function token(): string
    {
        if (empty($_SESSION[self::KEY])) {
            $_SESSION[self::KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::KEY];
    }

    /** En-tête X-CSRF-Token d'abord, puis le champ POST csrf_token. */
    public static function check(): bool
    {
        $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
        $expected = $_SESSION[self::KEY] ?? '';

        return is_string($sent) && $expected !== '' && hash_equals($expected, $sent);
    }

    public static function field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(self::token()) . '">';
    }
}
