<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Erreur métier avec un code stable, lisible par le frontend et le mobile.
 *
 * Exemple : throw new ApiException('Ce numéro est déjà utilisé.', 'phone_taken', 409);
 */
class ApiException extends HttpException
{
    public function __construct(
        string $message,
        public readonly string $errorCode,
        int $status = 400,
        public readonly ?array $errors = null,
        array $headers = [],
    ) {
        parent::__construct($status, $message, null, $headers);
    }
}
