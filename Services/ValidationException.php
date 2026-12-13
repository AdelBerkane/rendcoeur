<?php

namespace Services;

/**
 * Erreurs de validation par champ : ['champ' => 'message en français'].
 */
final class ValidationException extends \RuntimeException
{
    /** @param array<string, string> $errors */
    public function __construct(private array $errors, string $message = 'Certains champs sont invalides.')
    {
        parent::__construct($message);
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->errors;
    }
}
