<?php

declare(strict_types=1);

namespace Controller;

use Core\Csrf;
use Core\View;
use Services\EditService;
use Services\ImageUploadService;
use Services\MaintenanceService;
use Services\NotFoundException;
use Services\ValidationException;

/**
 * Page d'édition (/edit, en français) et ses points d'entrée JSON.
 * La page est protégée par AuthController::requireAuth() ; chaque point d'entrée JSON passe d'abord
 * par guardApi() (session, taille du corps, CSRF). Voir workflows_SKILL.md.
 */
final class EditController
{
    public function __construct(private EditService $service = new EditService())
    {
    }

    public function index(): void
    {
        $sections = [];
        foreach (array_keys(EditService::TABLES) as $table) {
            $sections[$table] = [
                'def'   => EditService::definition($table),
                'items' => $this->service->items($table),
            ];
        }

        $maxUpload = ImageUploadService::maxLabel();

        // Chaînes dont edit.js a besoin (bloc #edit-i18n), jamais recopiées dans le JS.
        $jsStrings = [
            'saving'        => 'Enregistrement…',
            'saved'         => 'Enregistré.',
            'deleting'      => 'Suppression…',
            'deleted'       => 'Supprimé.',
            'confirmDelete' => 'Supprimer « {name} » ? Ses images seront retirées aussi. Cette action est définitive.',
            'confirmCancel' => 'Abandonner ce nouvel élément ? Ce qui a été saisi sera perdu.',
            'confirmLeave'  => 'Des modifications ne sont pas enregistrées. Quitter quand même ?',
            'unsaved'       => 'Modifications non enregistrées.',
            'invalid'       => 'Rien n’a été enregistré : corrigez les champs indiqués.',
            'network'       => 'Le serveur ne répond pas. Vérifiez la connexion puis réessayez.',
            'session'       => 'Session expirée : reconnectez-vous (vos modifications ne sont pas enregistrées).',
            'csrf'          => 'Jeton de sécurité invalide : rechargez la page.',
            'tooLarge'      => 'Envoi trop lourd : ' . $maxUpload . ' au maximum par image, et moins au total. Envoyez les images en plusieurs fois.',
            'fileTooLarge'  => 'Image trop lourde : {max} au maximum.',
            'technical'     => 'Problème technique : rien n’a été enregistré. Réessayez plus tard.',
            'moved'          => 'Ordre enregistré.',
            'maintenanceOn'  => 'Maintenance activée : les visiteurs voient la page de maintenance.',
            'maintenanceOff' => 'Maintenance désactivée : le site est visible.',
        ];

        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex, nofollow');
        View::render('edit/index', [
            'pageTitle'   => 'Édition',
            'sections'    => $sections,
            'maintenance' => [
                'switch' => MaintenanceService::switchState(),
                'config' => MaintenanceService::configEnabled(),
            ],
            'maxUpload'      => $maxUpload,
            'maxUploadBytes' => ImageUploadService::maxBytes(),
            'maxPostBytes'   => ImageUploadService::iniBytes((string) ini_get('post_max_size')),
            'jsStrings'      => $jsStrings,
        ], 'edit/layout');
    }

    /** POST /edit/item/save : table, id (vide = création), champs, fichiers. */
    public function save(): void
    {
        $table = self::param('table');
        $key = self::param('id');

        try {
            $result = $this->service->save($table, $key, $_POST, $_FILES);
            $item = $this->service->find($table, $result['key']);
            self::json(200, [
                'ok'      => true,
                'id'      => $result['key'],
                'html'    => self::renderItem($table, $item),
                'message' => $result['message'],
            ]);
        } catch (ValidationException $e) {
            self::json(422, ['ok' => false, 'errors' => $e->errors(), 'message' => $e->getMessage()]);
        } catch (NotFoundException $e) {
            self::json(404, ['ok' => false, 'message' => $e->getMessage()]);
        } catch (\Throwable $e) {
            self::serverError('save ' . $table, $e);
        }
    }

    /** POST /edit/item/delete : table, id. */
    public function delete(): void
    {
        $table = self::param('table');
        $key = self::param('id');

        try {
            $this->service->delete($table, $key);
            self::json(200, ['ok' => true, 'id' => $key, 'message' => 'Supprimé.']);
        } catch (NotFoundException $e) {
            self::json(404, ['ok' => false, 'message' => $e->getMessage()]);
        } catch (\Throwable $e) {
            self::serverError('delete ' . $table, $e);
        }
    }

    /** POST /edit/item/move : table, id, direction (up | down). Répond avec le nouvel ordre. */
    public function move(): void
    {
        $table = self::param('table');

        try {
            $order = $this->service->move($table, self::param('id'), self::param('direction'));
            self::json(200, ['ok' => true, 'order' => array_map('strval', $order), 'message' => 'Ordre enregistré.']);
        } catch (NotFoundException $e) {
            self::json(404, ['ok' => false, 'message' => $e->getMessage()]);
        } catch (\Throwable $e) {
            self::serverError('move ' . $table, $e);
        }
    }

    /** POST /edit/maintenance : on=1|0. Répond avec le nouvel état. */
    public function maintenance(): void
    {
        $on = self::param('on') === '1';

        try {
            MaintenanceService::setSwitch($on);
            self::json(200, [
                'ok'      => true,
                'on'      => $on,
                'active'  => MaintenanceService::isActive(),
                'message' => $on
                    ? 'Maintenance activée : les visiteurs voient la page de maintenance.'
                    : (MaintenanceService::configEnabled()
                        ? 'Interrupteur éteint, mais la maintenance reste active par config/maintenance.php.'
                        : 'Maintenance désactivée : le site est visible.'),
            ]);
        } catch (\Throwable $e) {
            self::serverError('maintenance', $e);
        }
    }

    /**
     * Avant chaque point d'entrée JSON : connecté (401), corps pas trop gros (413), jeton CSRF (403).
     * Un corps plus gros que post_max_size arrive vide ($_POST et $_FILES), d'où le test avant le CSRF.
     */
    public static function guardApi(): void
    {
        if (!AuthController::isAuthenticated()) {
            self::json(401, ['ok' => false, 'message' => 'Session expirée : reconnectez-vous.', 'login' => '/login']);
        }

        $limit = ImageUploadService::iniBytes((string) ini_get('post_max_size'));
        $length = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        if ($limit > 0 && $length > $limit) {
            self::json(413, [
                'ok'      => false,
                'message' => 'Envoi trop lourd : ' . ImageUploadService::maxLabel()
                    . ' au maximum par image, et moins au total. Envoyez les images en plusieurs fois.',
            ]);
        }

        if (!Csrf::check()) {
            self::json(403, ['ok' => false, 'message' => 'Jeton de sécurité invalide : rechargez la page.']);
        }
    }

    public static function json(int $status, array $body): never
    {
        // Rien d'autre que le JSON dans la réponse (ex. avertissement de PHP sur un corps trop gros).
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex, nofollow');
        echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    /** HTML d'un élément, tel qu'affiché sur /edit. */
    public static function renderItem(string $table, array $item): string
    {
        return View::fetch('edit/item', [
            'table' => $table,
            'def'   => EditService::definition($table),
            'item'  => $item,
        ]);
    }

    private static function param(string $name): string
    {
        $value = $_POST[$name] ?? '';
        return is_string($value) ? trim($value) : '';
    }

    private static function serverError(string $context, \Throwable $e): never
    {
        error_log('[edit] ' . $context . ' : ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        self::json(500, ['ok' => false, 'message' => 'Problème technique : rien n’a été enregistré. Réessayez plus tard.']);
    }
}
