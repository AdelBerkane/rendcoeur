<?php

namespace Controller;

use Core\Csrf;
use Core\Lang;
use Services\ContactService;
use Services\ValidationException;

/**
 * POST /contact. Fonctionne sans JavaScript : POST → redirection → GET vers /#contact ou /en#contact.
 * La langue vient du champ caché lang (liste blanche), les messages suivent cette langue.
 */
final class ContactController
{
    public function send(): void
    {
        Lang::set(is_string($_POST['lang'] ?? null) ? $_POST['lang'] : Lang::DEFAULT);

        $service = new ContactService();
        $old = [
            'nom'     => (string) ($_POST['nom'] ?? ''),
            'email'   => (string) ($_POST['email'] ?? ''),
            'message' => (string) ($_POST['message'] ?? ''),
        ];

        if (!Csrf::check()) {
            // Aussi le cas d'un corps trop gros : PHP vide alors $_POST.
            ContactService::flash('error', Lang::t('contact.error.session'), [], $old);
            $this->back();
        }

        if ($service->isLikelyBot($_POST)) {
            // Rien ne doit trahir le piège : même réponse qu'un envoi réussi.
            ContactService::flash('success', Lang::t('contact.success'));
            $this->back();
        }

        if ($service->isThrottled()) {
            ContactService::flash('error', Lang::t('contact.error.throttle'), [], $old);
            $this->back();
        }

        try {
            $service->send($service->validate($_POST));
            ContactService::flash('success', Lang::t('contact.success'));
        } catch (ValidationException $e) {
            ContactService::flash('error', $e->getMessage(), $e->errors(), $old);
        } catch (\Throwable $e) {
            error_log('[contact] ' . $e->getMessage());
            ContactService::flash('error', Lang::t('contact.error.technical'), [], $old);
        }

        $this->back();
    }

    private function back(): never
    {
        header('Location: ' . Lang::url('/') . '#contact', true, 303);
        exit;
    }
}
