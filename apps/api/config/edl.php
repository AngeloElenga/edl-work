<?php

return [

    'auth' => [
        // Durée de vie d'un jeton de connexion (un appareil).
        'token_ttl_days' => (int) env('EDL_TOKEN_TTL_DAYS', 30),
    ],

    'otp' => [
        'length' => 6,
        'ttl_minutes' => (int) env('EDL_OTP_TTL_MINUTES', 10),
        'max_attempts' => 5,
        'resend_cooldown_seconds' => (int) env('EDL_OTP_COOLDOWN_SECONDS', 60),
        'max_per_hour' => 5,
        // En local uniquement : renvoie le code dans la réponse pour faciliter les tests du frontend.
        'expose_in_local' => (bool) env('EDL_OTP_EXPOSE_IN_LOCAL', true),
    ],

    'sms' => [
        // log : écrit le SMS dans storage/logs (développement). Fournisseur réel à brancher.
        'driver' => env('SMS_DRIVER', 'log'),
        'sender' => env('SMS_SENDER', 'EDL'),
    ],

];
