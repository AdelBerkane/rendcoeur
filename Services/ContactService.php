<?php

namespace Services;

use Core\Csrf;
use Core\Lang;
use Core\Session;

/**
 * Formulaire de contact : état du formulaire pour la vue, anti-spam, validation, envoi.
 * Messages au visiteur dans la langue de la page (Lang) ; l'email à l'artiste reste en français.
 */
final class ContactService
{
    public const MAX = ['nom' => 100, 'email' => 254, 'message' => 5000];
    public const MESSAGE_MIN = 10;

    /** Nom du champ piège, caché aux humains. */
    public const HONEYPOT = 'site_web';

    /** Un humain met plus de quelques secondes à remplir le formulaire. */
    private const MIN_FILL_SECONDS = 3;

    /** Un message par minute et par session. */
    private const THROTTLE_SECONDS = 60;

    private const FLASH = 'contact_flash';
    private const LAST_SENT = 'contact_last_sent';
    private const EMPTY_INPUT = ['nom' => '', 'email' => '', 'message' => ''];

    public function __construct(private ?Mailer $mailer = null)
    {
    }

    /**
     * Données pour la vue : résultat du dernier envoi (flash), erreurs, saisie précédente, jeton horodaté.
     */
    public static function formState(): array
    {
        $flash = Session::pull(self::FLASH, []);

        return [
            'status'   => $flash['status'] ?? null,     // 'success' | 'error' | null
            'message'  => $flash['message'] ?? null,
            'errors'   => $flash['errors'] ?? [],
            'old'      => $flash['old'] ?? self::EMPTY_INPUT,
            'started'  => self::signedTimestamp(),
            'honeypot' => self::HONEYPOT,
            'max'      => self::MAX,
            'min'      => ['message' => self::MESSAGE_MIN],
        ];
    }

    /** Piège rempli, jeton horodaté invalide, ou formulaire envoyé trop vite. */
    public function isLikelyBot(array $post): bool
    {
        if (trim((string) ($post[self::HONEYPOT] ?? '')) !== '') {
            return true;
        }

        $started = self::verifyTimestamp((string) ($post['started'] ?? ''));
        return $started === null || time() - $started < self::MIN_FILL_SECONDS;
    }

    public function isThrottled(): bool
    {
        $last = (int) ($_SESSION[self::LAST_SENT] ?? 0);
        return $last > 0 && time() - $last < self::THROTTLE_SECONDS;
    }

    /**
     * @return array{nom: string, email: string, message: string}
     * @throws ValidationException
     */
    public function validate(array $post): array
    {
        $data = [];
        $errors = [];
        foreach (array_keys(self::MAX) as $field) {
            $value = $post[$field] ?? '';
            if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
                $errors[$field] = Lang::t('contact.error.encoding');
                $value = '';
            }
            $data[$field] = trim(str_replace("\r\n", "\n", $value));
        }
        // Le nom finit dans l'en-tête Reply-To : une seule ligne, sans caractère de contrôle.
        $data['nom'] = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $data['nom']));
        $data['email'] = mb_strtolower($data['email']);

        $errors += array_filter([
            'nom'     => $this->checkName($data['nom']),
            'email'   => $this->checkEmail($data['email']),
            'message' => $this->checkMessage($data['message']),
        ]);

        if ($errors) {
            throw new ValidationException($errors, Lang::t('contact.error.invalid'));
        }

        return $data;
    }

    private function checkName(string $nom): ?string
    {
        if ($nom === '') {
            return Lang::t('contact.error.name_empty');
        }
        if (mb_strlen($nom) > self::MAX['nom']) {
            return Lang::t('contact.error.name_max', ['max' => self::MAX['nom']]);
        }
        return null;
    }

    private function checkEmail(string $email): ?string
    {
        if ($email === '') {
            return Lang::t('contact.error.email_empty');
        }
        if (mb_strlen($email) > self::MAX['email'] || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return Lang::t('contact.error.email');
        }
        return null;
    }

    private function checkMessage(string $message): ?string
    {
        $length = mb_strlen($message);
        if ($length === 0) {
            return Lang::t('contact.error.msg_empty');
        }
        if ($length < self::MESSAGE_MIN) {
            return Lang::t('contact.error.msg_min', ['min' => self::MESSAGE_MIN]);
        }
        if ($length > self::MAX['message']) {
            return Lang::t('contact.error.msg_max', ['max' => self::MAX['message']]);
        }
        return null;
    }

    /** @throws \RuntimeException */
    public function send(array $data): void
    {
        $mailer = $this->mailer ??= new Mailer();

        // Email en français pour l'artiste, quelle que soit la langue du visiteur.
        $language = Lang::get() === 'en' ? 'anglais (/en)' : 'français (/)';
        $body = "Nouveau message depuis le formulaire de contact du site.\n\n"
            . "Langue du visiteur : {$language}\n"
            . "Nom : {$data['nom']}\n"
            . "Email : {$data['email']}\n\n"
            . "Message :\n{$data['message']}\n";

        $mailer->send(
            (string) $mailer->config('contact_to'),
            'Nouveau message de ' . $data['nom'],
            $body,
            $data['email'],
            $data['nom']
        );

        $_SESSION[self::LAST_SENT] = time();
    }

    public static function flash(string $status, string $message, array $errors = [], array $old = []): void
    {
        $_SESSION[self::FLASH] = [
            'status'  => $status,
            'message' => $message,
            'errors'  => $errors,
            'old'     => array_intersect_key($old, self::EMPTY_INPUT) + self::EMPTY_INPUT,
        ];
    }

    /** "horodatage.signature", signé avec le jeton CSRF de la session. */
    private static function signedTimestamp(): string
    {
        $ts = (string) time();
        return $ts . '.' . hash_hmac('sha256', $ts, Csrf::token());
    }

    private static function verifyTimestamp(string $value): ?int
    {
        [$ts, $sig] = array_pad(explode('.', $value, 2), 2, '');
        if (!ctype_digit($ts) || $sig === '') {
            return null;
        }
        return hash_equals(hash_hmac('sha256', $ts, Csrf::token()), $sig) ? (int) $ts : null;
    }
}
