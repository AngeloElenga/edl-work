<?php

namespace App\Services\AI\Drivers;

use App\Services\AI\AiResult;
use Illuminate\Support\Facades\Http;

/**
 * Toute API compatible « chat completions » : OpenAI, Google Gemini (AI Studio),
 * xAI Grok, Mistral, Groq… Chaque fournisseur a sa section dans config/ai.php.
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

        $response = Http::withToken((string) ($config['key'] ?? ''))
            ->timeout((int) config('ai.timeout'))
            ->post((string) $config['url'], $payload)
            ->throw()
            ->json();

        return new AiResult(
            (string) ($response['choices'][0]['message']['content'] ?? ''),
            (int) ($response['usage']['prompt_tokens'] ?? 0),
            (int) ($response['usage']['completion_tokens'] ?? 0),
            $response['model'] ?? ($config['model'] ?? null),
        );
    }
}
