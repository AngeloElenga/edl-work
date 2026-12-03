<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;

/**
 * Format JSON commun à toute l'API (voir docs/API.md).
 *
 * Succès : { "data": ..., "message"?: "...", "meta"?: {...} }
 * Erreur : { "message": "...", "code": "...", "errors"?: { champ: [messages] } }
 */
final class ApiResponse
{
    public static function success(mixed $data = null, ?string $message = null, int $status = 200, array $meta = []): JsonResponse
    {
        $payload = ['data' => $data];

        if ($message !== null) {
            $payload['message'] = $message;
        }

        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $status);
    }

    public static function created(mixed $data = null, ?string $message = null): JsonResponse
    {
        return self::success($data, $message, 201);
    }

    public static function noContent(): JsonResponse
    {
        return response()->json(null, 204);
    }

    public static function error(string $message, string $code, int $status, ?array $errors = null, array $headers = []): JsonResponse
    {
        $payload = ['message' => $message, 'code' => $code];

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status, $headers);
    }
}
