<?php

namespace Controller;

use Core\Csrf;
use Services\ContactService;
use Services\ValidationException;

/**
 * POST /contact. Fonctionne sans JavaScript : POST → redirection → GET vers /#contact.
 */
final class ContactController
{
    public function send(): void
    {
        $service = new ContactService();
        $old = [
            'nom'     => (string) ($_POST['nom'] ?? ''),
            'email'   => (string) ($_POST['email'] ?? ''),
            'message' => (string) ($_POST['message'] ?? ''),
        ];

        if (!Csrf::check()) {
            // Aussi le cas d'un corps trop gros : PHP vide alors $_POST.
            ContactService::flash('error', 'La session a expiré. Merci de renvoyer le formulaire.', [], $old);
            $this->back();
        }

        if ($service->isLikelyBot($_POST)) {
            // Rien ne doit trahir le piège : même réponse qu'un envoi réussi.
            ContactService::flash('success', 'Merci, votre message a bien été envoyé.');
            $this->back();
        }

        if ($service->isThrottled()) {
            ContactService::flash('error', 'Un message vient d’être envoyé. Merci de patienter une minute avant de réessayer.', [], $old);
            $this->back();
        }

        try {
            $service->send($service->validate($_POST));
            ContactService::flash('success', 'Merci, votre message a bien été envoyé.');
        } catch (ValidationException $e) {
            ContactService::flash('error', $e->getMessage(), $e->errors(), $old);
        } catch (\Throwable $e) {
            error_log('[contact] ' . $e->getMessage());
            ContactService::flash('error', 'Le message n’a pas pu être envoyé à cause d’un problème technique. Merci de réessayer plus tard.', [], $old);
        }

        $this->back();
    }

    private function back(): never
    {
        header('Location: /#contact', true, 303);
        exit;
    }
}
