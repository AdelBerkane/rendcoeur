<?php

declare(strict_types=1);

namespace Controller;

use Core\Csrf;
use Core\Session;
use Core\View;
use Models\OtpRequestModel;
use Services\Mailer;

/**
 * Connexion à la page d'édition : adresse email → code à 6 chiffres par email → /edit.
 * En français seulement. POST → redirection → GET, messages passés par auth_error / auth_info.
 * Voir workflows_SKILL.md (Login and OTP).
 */
final class AuthController
{
    /** Une demande de code par minute et 5 par heure, par adresse. */
    private const REQUEST_GAP = 60;
    private const REQUESTS_PER_HOUR = 5;

    /** Code valable 5 minutes, abandonné après 5 essais faux. */
    private const OTP_TTL = 300;
    private const OTP_MAX_ATTEMPTS = 5;

    private const SENT = 'Si cette adresse est autorisée, un code de connexion vient d’y être envoyé. Il est valable 5 minutes.';

    public function showLogin(): void
    {
        if (self::isAuthenticated()) {
            self::redirect('/edit');
        }
        self::render('edit/login', 'Connexion');
    }

    public function handleLogin(): void
    {
        if (!Csrf::check()) {
            self::fail('La session a expiré. Merci de réessayer.', '/login');
        }

        $email = strtolower(trim((string) (is_string($_POST['email'] ?? null) ? $_POST['email'] : '')));
        if ($email === '' || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            self::fail('Cette adresse email ne semble pas valide.', '/login');
        }

        $hash = OtpRequestModel::hash($email);
        try {
            $counts = OtpRequestModel::counts($hash, self::REQUEST_GAP);
            if ($counts['recent'] > 0) {
                self::fail('Un code vient d’être demandé pour cette adresse. Patientez une minute avant d’en demander un autre.', '/login');
            }
            if ($counts['hour'] >= self::REQUESTS_PER_HOUR) {
                self::fail('Trop de codes demandés pour cette adresse. Réessayez dans une heure.', '/login');
            }
            // Toute adresse est enregistrée, autorisée ou non : la limite ne trahit pas qui est éditeur.
            OtpRequestModel::record($hash);
        } catch (\PDOException | \RuntimeException $e) {
            // Sans limite lisible, pas de code : on ne saute jamais la limite.
            error_log('[auth] limite des codes illisible : ' . $e->getMessage());
            self::fail('La connexion est indisponible pour le moment (problème technique). Réessayez plus tard.', '/login');
        }

        // Un code seulement pour une adresse autorisée ; les autres n'en ont pas, rien ne peut correspondre.
        $allowed = in_array($email, self::allowedEmails(), true);
        $code = $allowed ? str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT) : null;

        // Une nouvelle demande remplace le code précédent.
        $_SESSION['otp_email'] = $email;
        $_SESSION['otp_code'] = $code;
        $_SESSION['otp_expires'] = time() + self::OTP_TTL;
        $_SESSION['otp_attempts'] = 0;

        if ($code !== null) {
            try {
                (new Mailer())->send(
                    $email,
                    'Votre code de connexion Rendcoeur',
                    "Bonjour,\n\n"
                    . "Votre code de connexion à la page d’édition du site Rendcoeur : {$code}\n\n"
                    . "Il est valable 5 minutes. Si vous n’avez pas demandé ce code, ignorez ce message.\n"
                );
            } catch (\Throwable $e) {
                error_log('[auth] envoi du code impossible : ' . $e->getMessage());
                self::clearOtp();
                self::fail('Le code n’a pas pu être envoyé (problème technique). Réessayez plus tard.', '/login');
            }
        }

        $_SESSION['auth_info'] = self::SENT;
        self::redirect('/otp-verify');
    }

    public function showOtpVerify(): void
    {
        if (self::isAuthenticated()) {
            self::redirect('/edit');
        }
        if (empty($_SESSION['otp_email'])) {
            self::redirect('/login');
        }
        self::render('edit/otp', 'Code de connexion', ['email' => (string) $_SESSION['otp_email']]);
    }

    public function handleOtpVerify(): void
    {
        if (empty($_SESSION['otp_email']) || (int) ($_SESSION['otp_expires'] ?? 0) < time()) {
            self::clearOtp();
            self::fail('Le code a expiré. Demandez-en un nouveau.', '/login');
        }
        if (!Csrf::check()) {
            self::fail('La session a expiré. Merci de réessayer.', '/otp-verify');
        }

        $typed = preg_replace('/\s+/', '', (string) (is_string($_POST['code'] ?? null) ? $_POST['code'] : ''));
        $code = $_SESSION['otp_code'] ?? null;

        if (!is_string($code) || !is_string($typed) || !hash_equals($code, $typed)) {
            $_SESSION['otp_attempts'] = (int) ($_SESSION['otp_attempts'] ?? 0) + 1;
            if ($_SESSION['otp_attempts'] >= self::OTP_MAX_ATTEMPTS) {
                self::clearOtp();
                self::fail('Trop d’essais. Demandez un nouveau code.', '/login');
            }
            $left = self::OTP_MAX_ATTEMPTS - $_SESSION['otp_attempts'];
            self::fail('Code incorrect. ' . $left . ' essai' . ($left > 1 ? 's' : '') . ' restant' . ($left > 1 ? 's' : '') . '.', '/otp-verify');
        }

        require_once ROOT . '/config/auth.php';
        self::clearOtp();
        Session::regenerate();
        $_SESSION['auth_authenticated'] = true;
        $_SESSION['auth_expires'] = time() + AUTH_SESSION_DURATION;
        self::redirect('/edit');
    }

    /** POST + CSRF seulement : un <img src="/logout"> d'un autre site ne déconnecte personne. */
    public function logout(): void
    {
        if (!Csrf::check()) {
            self::fail('La session a expiré. Rechargez la page puis réessayez.', self::isAuthenticated() ? '/edit' : '/login');
        }
        Session::destroy();
        self::redirect('/login');
    }

    /** GET /logout ne déconnecte pas : il renvoie vers la page qui porte le bouton. */
    public function logoutRedirect(): void
    {
        self::redirect(self::isAuthenticated() ? '/edit' : '/login');
    }

    public static function isAuthenticated(): bool
    {
        if (empty($_SESSION['auth_authenticated'])) {
            return false;
        }
        if ((int) ($_SESSION['auth_expires'] ?? 0) < time()) {
            // Session connectée expirée : on déconnecte.
            unset($_SESSION['auth_authenticated'], $_SESSION['auth_expires']);
            return false;
        }
        return true;
    }

    /**
     * Middleware de /edit et de tout ce qui est en dessous. La page (GET) redirige vers /login ;
     * les points d'entrée JSON (POST) répondent 401, car fetch() suivrait une redirection comme un succès.
     */
    public static function requireAuth(): void
    {
        if (self::isAuthenticated()) {
            return;
        }
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' || ($_SERVER['REQUEST_METHOD'] ?? '') === 'HEAD') {
            self::redirect('/login');
        }
        EditController::json(401, ['ok' => false, 'message' => 'Session expirée : reconnectez-vous.', 'login' => '/login']);
    }

    /** @return string[] */
    private static function allowedEmails(): array
    {
        require_once ROOT . '/config/auth.php';
        return AUTH_ALLOWED_EMAILS;
    }

    private static function clearOtp(): void
    {
        unset($_SESSION['otp_email'], $_SESSION['otp_code'], $_SESSION['otp_expires'], $_SESSION['otp_attempts']);
    }

    private static function render(string $view, string $title, array $data = []): void
    {
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex, nofollow');
        View::render($view, $data + [
            'pageTitle' => $title,
            'error'     => Session::pull('auth_error'),
            'info'      => Session::pull('auth_info'),
        ], 'edit/layout');
    }

    private static function fail(string $message, string $to): never
    {
        $_SESSION['auth_error'] = $message;
        self::redirect($to);
    }

    private static function redirect(string $to): never
    {
        header('Location: ' . $to, true, 303);
        exit;
    }
}
