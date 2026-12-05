<?php

/*
 * Intelligence artificielle (cahier §4.1, PROJECT_CONTEXT §5.4).
 * Fournisseur interchangeable : aucun module n'appelle un fournisseur directement.
 * Sans clé, les fonctions IA sont simplement indisponibles ; le reste de la plateforme fonctionne.
 */
return [
    // none | anthropic | openai | gemini | groq | grok
    'provider' => env('AI_PROVIDER', 'none'),

    // Fournisseur de secours, essayé si le principal échoue (quota gratuit épuisé, panne…). Vide = aucun.
    // AI_FALLBACK est accepté aussi (nom utilisé dans AStore).
    'fallback_provider' => env('AI_FALLBACK_PROVIDER', env('AI_FALLBACK')),

    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-haiku-4-5'),
        'url' => env('ANTHROPIC_URL', 'https://api.anthropic.com/v1/messages'),
    ],

    'openai' => [
        'key' => env('OPENAI_API_KEY'),
        'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
        'url' => env('OPENAI_URL', 'https://api.openai.com/v1/chat/completions'),
    ],

    // Google AI Studio (Gemini), via son point d'accès compatible OpenAI.
    // Offre gratuite : Google peut utiliser les données envoyées pour améliorer ses produits.
    // Ne l'utiliser qu'avec des données fictives tant que le compte n'est pas payant.
    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        // « lite » : plus rapide et moins souvent saturé sur l'offre gratuite (même choix qu'AStore).
        'model' => env('GEMINI_MODEL', 'gemini-flash-lite-latest'),
        'url' => env('GEMINI_URL', 'https://generativelanguage.googleapis.com/v1beta/openai/chat/completions'),
        'reasoning_effort' => env('GEMINI_REASONING_EFFORT', 'low'),
        'extra_tokens' => (int) env('GEMINI_EXTRA_TOKENS', 1024),
    ],

    // Groq (groq.com, offre gratuite rapide), compatible OpenAI. À ne pas confondre avec Grok (xAI).
    'groq' => [
        'key' => env('GROQ_API_KEY'),
        'model' => env('GROQ_MODEL', 'openai/gpt-oss-120b'),
        'url' => env('GROQ_URL', 'https://api.groq.com/openai/v1/chat/completions'),
        'reasoning_effort' => env('GROQ_REASONING_EFFORT', 'low'),
        'extra_tokens' => (int) env('GROQ_EXTRA_TOKENS', 1500),
    ],

    // xAI (Grok), compatible OpenAI.
    'grok' => [
        'key' => env('XAI_API_KEY'),
        'model' => env('XAI_MODEL', 'grok-4.7'),
        'url' => env('XAI_URL', 'https://api.x.ai/v1/chat/completions'),
        'reasoning_effort' => env('XAI_REASONING_EFFORT'),
        'extra_tokens' => (int) env('XAI_EXTRA_TOKENS', 0),
    ],

    'timeout' => (int) env('AI_TIMEOUT', 45),

    // Plafond de dépenses mensuel, en centimes de dollar (2 000 = 20 USD). 0 = pas de plafond.
    'monthly_budget_cents' => (int) env('AI_MONTHLY_BUDGET_CENTS', 2000),

    // Prix indicatifs par million de jetons, en centimes de dollar, pour estimer le coût et appliquer le plafond.
    'price_per_million' => [
        'input' => (int) env('AI_PRICE_INPUT_CENTS', 100),
        'output' => (int) env('AI_PRICE_OUTPUT_CENTS', 500),
    ],

    // Nombre maximal de demandes par utilisateur et par jour, toutes fonctions confondues.
    'daily_limit_per_user' => (int) env('AI_DAILY_LIMIT_PER_USER', 30),
];
