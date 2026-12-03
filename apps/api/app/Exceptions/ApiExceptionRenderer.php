<?php

namespace App\Exceptions;

use App\Http\Responses\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Transforme toute exception levée sous /api en réponse JSON au format commun.
 * Les détails techniques ne sont exposés qu'en mode debug.
 */
final class ApiExceptionRenderer
{
    private const CODES = [
        400 => ['bad_request', 'Requête invalide.'],
        401 => ['unauthenticated', 'Vous devez être connecté.'],
        403 => ['forbidden', 'Vous n’avez pas l’autorisation d’effectuer cette action.'],
        404 => ['not_found', 'Ressource introuvable.'],
        405 => ['method_not_allowed', 'Méthode non autorisée.'],
        409 => ['conflict', 'Conflit avec l’état actuel de la ressource.'],
        413 => ['payload_too_large', 'Fichier ou requête trop volumineux.'],
        419 => ['session_expired', 'La session a expiré. Veuillez réessayer.'],
        422 => ['validation_failed', 'Les données envoyées sont invalides.'],
        423 => ['locked', 'Ressource verrouillée.'],
        429 => ['too_many_requests', 'Trop de requêtes. Veuillez patienter avant de réessayer.'],
        500 => ['server_error', 'Une erreur interne est survenue.'],
        503 => ['service_unavailable', 'Service momentanément indisponible.'],
    ];

    public static function render(Throwable $e): ?JsonResponse
    {
        if ($e instanceof HttpResponseException) {
            return null; // réponse déjà construite volontairement
        }

        if ($e instanceof ValidationException) {
            return ApiResponse::error(self::CODES[422][1], self::CODES[422][0], 422, $e->errors());
        }

        if ($e instanceof AuthenticationException) {
            return ApiResponse::error(self::CODES[401][1], self::CODES[401][0], 401);
        }

        if ($e instanceof HttpExceptionInterface) {
            $status = $e->getStatusCode();
            [$code, $default] = self::CODES[$status] ?? ['http_error', 'Erreur.'];

            // Les messages par défaut de Symfony/Laravel sont en anglais et techniques :
            // on garde un message métier explicite, sinon le message français standard.
            $message = $e instanceof ApiException ? $e->getMessage() : $default;
            $code = $e instanceof ApiException ? $e->errorCode : $code;

            return ApiResponse::error($message, $code, $status, $e instanceof ApiException ? $e->errors : null, $e->getHeaders());
        }

        $payload = ['message' => self::CODES[500][1], 'code' => self::CODES[500][0]];

        if (config('app.debug')) {
            $payload['debug'] = [
                'exception' => $e::class,
                'message' => $e->getMessage(),
                'file' => $e->getFile().':'.$e->getLine(),
            ];
        }

        return response()->json($payload, 500);
    }
}
