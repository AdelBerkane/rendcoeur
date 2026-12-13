<?php

namespace Services;

use PHPMailer\PHPMailer\PHPMailer;

/**
 * Envoi d'emails en texte brut via PHPMailer (config/mail.php).
 * Avec le driver 'log', les messages sont écrits dans storage/mail.log au lieu d'être envoyés.
 */
final class Mailer
{
    private array $config;

    public function __construct(?array $config = null)
    {
        $this->config = $config ?? require ROOT . '/config/mail.php';
    }

    public function config(string $key): mixed
    {
        return $this->config[$key] ?? null;
    }

    /**
     * @throws \RuntimeException si la configuration manque ou si l'envoi échoue
     */
    public function send(string $to, string $subject, string $body, ?string $replyTo = null, string $replyName = ''): void
    {
        if ($this->config['driver'] === 'log') {
            $this->log($to, $subject, $body, $replyTo);
            return;
        }

        if ($to === '' || $this->config['host'] === '' || $this->config['from_email'] === '') {
            throw new \RuntimeException('Configuration email incomplète (config/mail.local.php).');
        }

        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $this->config['host'];
        $mail->Port = (int) $this->config['port'];
        $mail->SMTPAuth = $this->config['username'] !== '';
        $mail->Username = $this->config['username'];
        $mail->Password = $this->config['password'];
        $mail->SMTPSecure = match ($this->config['encryption']) {
            'ssl'   => PHPMailer::ENCRYPTION_SMTPS,
            'tls'   => PHPMailer::ENCRYPTION_STARTTLS,
            default => '',
        };
        $mail->CharSet = PHPMailer::CHARSET_UTF8;
        $mail->setFrom($this->config['from_email'], $this->config['from_name']);
        $mail->addAddress($to);
        if ($replyTo !== null) {
            $mail->addReplyTo($replyTo, $replyName);
        }
        $mail->Subject = $subject;
        $mail->isHTML(false);
        $mail->Body = $body;

        try {
            $mail->send();
        } catch (\PHPMailer\PHPMailer\Exception $e) {
            throw new \RuntimeException('Échec de l’envoi : ' . $mail->ErrorInfo, 0, $e);
        }
    }

    private function log(string $to, string $subject, string $body, ?string $replyTo): void
    {
        $entry = sprintf(
            "==== %s\nÀ : %s\nRépondre à : %s\nSujet : %s\n\n%s\n\n",
            date('c'),
            $to !== '' ? $to : '(contact_to non configuré)',
            $replyTo ?? '-',
            $subject,
            $body
        );
        if (file_put_contents(ROOT . '/storage/mail.log', $entry, FILE_APPEND | LOCK_EX) === false) {
            throw new \RuntimeException('Impossible d’écrire dans storage/mail.log.');
        }
    }
}
