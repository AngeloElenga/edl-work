<?php

namespace App\Support;

/**
 * Jeton signé par le serveur, court et infalsifiable (cahier §G.1 : QR code dynamique).
 * Format : base64url(données JSON) . base64url(HMAC-SHA256).
 */
final class SignedToken
{
    public static function make(array $payload, int $ttlSeconds): string
    {
        $payload['exp'] = now()->getTimestamp() + $ttlSeconds;
        $payload['nonce'] = bin2hex(random_bytes(8));

        $data = self::encode(json_encode($payload, JSON_THROW_ON_ERROR));

        return $data.'.'.self::encode(self::sign($data));
    }

    /** Retourne les données si la signature est valide et le jeton non expiré, sinon null. */
    public static function read(string $token): ?array
    {
        $parts = explode('.', $token);

        if (count($parts) !== 2) {
            return null;
        }

        [$data, $signature] = $parts;

        if (! hash_equals(self::encode(self::sign($data)), $signature)) {
            return null;
        }

        $payload = json_decode((string) self::decode($data), true);

        if (! is_array($payload) || ($payload['exp'] ?? 0) < now()->getTimestamp()) {
            return null;
        }

        return $payload;
    }

    private static function sign(string $data): string
    {
        return hash_hmac('sha256', $data, (string) config('app.key'), true);
    }

    private static function encode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private static function decode(string $value): string|false
    {
        return base64_decode(strtr($value, '-_', '+/'), true);
    }
}
