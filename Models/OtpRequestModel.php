<?php

declare(strict_types=1);

namespace Models;

use Core\Database;

/**
 * Demandes de code de connexion (table otp_requests), pour limiter leur nombre par adresse.
 * Seul le sha256 de l'adresse en minuscules est stocké, jamais l'adresse.
 */
final class OtpRequestModel
{
    public static function hash(string $email): string
    {
        return hash('sha256', strtolower(trim($email)));
    }

    /**
     * Demandes de cette adresse dans les $gap dernières secondes et dans la dernière heure.
     * Les durées sont comparées en SQL, jamais avec l'horloge de PHP.
     *
     * @return array{recent: int, hour: int}
     */
    public static function counts(string $emailHash, int $gap): array
    {
        $row = Database::fetch(
            'select coalesce(sum(o.created_at > now() - interval :gap second), 0) as recent,
                    count(*) as hour
             from otp_requests o
             where o.email_hash = :hash
               and o.created_at > now() - interval 3600 second',
            ['gap' => $gap, 'hash' => $emailHash]
        );
        return ['recent' => (int) ($row['recent'] ?? 0), 'hour' => (int) ($row['hour'] ?? 0)];
    }

    /** Enregistre une demande et purge celles de plus d'une heure. */
    public static function record(string $emailHash): void
    {
        Database::query('delete from otp_requests where created_at < now() - interval 3600 second');
        Database::query('insert into otp_requests (email_hash) values (:hash)', ['hash' => $emailHash]);
    }
}
