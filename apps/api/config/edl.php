<?php

return [

    // Adresse du site Next.js : liens dans les e-mails.
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:3000'),

    'auth' => [
        // Durée de vie d'un jeton de connexion (un appareil).
        'token_ttl_days' => (int) env('EDL_TOKEN_TTL_DAYS', 30),
    ],

    'legal' => [
        // À changer à chaque nouvelle version des CGU ou de la politique de confidentialité.
        'terms_version' => env('EDL_TERMS_VERSION', '2026-12'),
        'privacy_version' => env('EDL_PRIVACY_VERSION', '2026-12'),
    ],

    'mfa' => [
        'issuer' => env('EDL_MFA_ISSUER', 'EDL'),
        // Délai pour saisir le code de l'application après le mot de passe.
        'challenge_ttl_minutes' => 5,
        'recovery_codes' => 8,
    ],

    'organizations' => [
        'max_per_user' => 5,
        'invitation_ttl_days' => 14,
        'logo_max_kb' => 2048,
        'document_max_kb' => 5120,
        'sectors' => [
            'agriculture' => 'Agriculture et élevage',
            'administration' => 'Administration publique',
            'btp' => 'Construction et BTP',
            'commerce' => 'Commerce et distribution',
            'education' => 'Éducation et formation',
            'energie' => 'Énergie et eau',
            'finance' => 'Banque, finance et assurance',
            'hotellerie' => 'Hôtellerie et restauration',
            'industrie' => 'Industrie et production',
            'informatique' => 'Informatique et numérique',
            'medias' => 'Médias et communication',
            'mines' => 'Mines et hydrocarbures',
            'ong' => 'ONG et organisations internationales',
            'sante' => 'Santé',
            'services' => 'Services aux entreprises',
            'telecoms' => 'Télécommunications',
            'transport' => 'Transport et logistique',
            'autre' => 'Autre secteur',
        ],
    ],

    'profile' => [
        'avatar_max_kb' => 2048,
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
