<?php

namespace App\Services\AI\Drivers;

use App\Services\AI\AiResult;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Toute API compatible « chat completions » : OpenAI, Google Gemini (AI Studio),
 * Groq, xAI Grok, Mistral… Chaque fournisseur a sa section dans config/ai.php.
 */
class OpenAiDriver implements AiDriver
{
    public function __construct(private readonly string $provider = 'openai') {}

    public function name(): string
    {
        return $this->provider;
    }

    public function generate(string $system, string $prompt, int $maxTokens): AiResult
    {
        $config = (array) config("ai.{$this->provider}");

        $payload = [
            'model' => $config['model'] ?? null,
            // Les modèles « qui réfléchissent » consomment une partie du budget avant de répondre.
            'max_tokens' => $maxTokens + (int) ($config['extra_tokens'] ?? 0),
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $prompt],
            ],
        ];

        if (! empty($config['reasoning_effort'])) {
            $payload['reasoning_effort'] = $config['reasoning_effort'];
        }

        // Délai de connexion court et deux nouvelles tentatives si le service est saturé (429, 503) :
        // au-delà, on passe vite au fournisseur de secours.
        $response = Http::withToken((string) ($config['key'] ?? ''))
            ->connectTimeout(8)
            ->timeout((int) config('ai.timeout'))
            ->retry(2, 1500, fn ($e) => $e instanceof RequestException && in_array($e->response->status(), [429, 503], true), throw: false)
            ->post((string) $config['url'], $payload);

        if (! $response->successful()) {
            throw new RuntimeException("{$this->provider} {$response->status()} : ".mb_substr($response->body(), 0, 200));
        }

        $response = $response->json();
        $text = trim((string) ($response['choices'][0]['message']['content'] ?? ''));
        if ($text === '') {
            // Réponse vide (souvent : budget de jetons épuisé par la réflexion) : le secours prend le relais.
            throw new RuntimeException("{$this->provider} : réponse vide");
        }

        return new AiResult(
            $text,
            (int) ($response['usage']['prompt_tokens'] ?? 0),
            (int) ($response['usage']['completion_tokens'] ?? 0),
            $response['model'] ?? ($config['model'] ?? null),
        );
    }
}
