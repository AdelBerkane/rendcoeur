<?php

declare(strict_types=1);

namespace Services;

use Controller\AuthController;
use Core\Lang;
use Core\View;
use Models\SettingModel;

/**
 * Mode maintenance : config/maintenance.php ('enabled') OU l'interrupteur de la page d'édition
 * (settings.maintenance = '1'). Table illisible → interrupteur compté éteint, seule la config s'applique.
 */
final class MaintenanceService
{
    private const SETTING = 'maintenance';

    /** Chemins toujours accessibles, pour pouvoir se connecter et saisir le contenu. */
    private const OPEN_PATHS = ['/login', '/otp-verify', '/logout', '/edit'];

    private static ?array $config = null;

    public static function config(): array
    {
        return self::$config ??= require ROOT . '/config/maintenance.php';
    }

    /**
     * État de l'interrupteur de /edit. null = table illisible (base indisponible, migration absente) :
     * compté comme éteint, et l'interrupteur est désactivé sur /edit.
     */
    public static function switchState(): ?bool
    {
        try {
            return SettingModel::get(self::SETTING) === '1';
        } catch (\Throwable $e) {
            error_log('[maintenance] lecture de settings impossible : ' . $e->getMessage());
            return null;
        }
    }

    public static function setSwitch(bool $on): void
    {
        SettingModel::set(self::SETTING, $on ? '1' : '0');
    }

    public static function configEnabled(): bool
    {
        return !empty(self::config()['enabled']);
    }

    public static function isActive(): bool
    {
        return self::configEnabled() || self::switchState() === true;
    }

    /**
     * Avant le routeur : en maintenance, toute adresse hors OPEN_PATHS reçoit la page de maintenance (503),
     * sauf pour les IP autorisées et les éditeurs connectés, qui voient le vrai site sans cache partagé.
     */
    public static function handle(string $uri): void
    {
        $path = '/' . trim((string) (parse_url($uri, PHP_URL_PATH) ?: '/'), '/');
        foreach (self::OPEN_PATHS as $open) {
            if ($path === $open || str_starts_with($path, $open . '/')) {
                return;
            }
        }

        if (!self::isActive()) {
            return;
        }

        if (self::ipAllowed() || AuthController::isAuthenticated()) {
            header('Cache-Control: private, no-store');
            return;
        }

        Lang::set(Lang::fromPath($path));
        http_response_code(503);
        header('Retry-After: 3600');
        header('Cache-Control: no-store');
        View::render('maintenance', ['pageTitle' => Lang::t('maintenance.title'), 'isError' => true]);
        exit;
    }

    private static function ipAllowed(): bool
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        return $ip !== '' && in_array($ip, (array) (self::config()['allowed_ips'] ?? []), true);
    }
}
