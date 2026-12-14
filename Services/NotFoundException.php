<?php

declare(strict_types=1);

namespace Services;

/**
 * Élément introuvable (table non modifiable, ligne supprimée entre-temps…) : 404 sur la page d'édition.
 */
final class NotFoundException extends \RuntimeException
{
    public function __construct(string $message = 'Élément introuvable. Rechargez la page.')
    {
        parent::__construct($message);
    }
}
