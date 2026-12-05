<?php

namespace App\Services\AI\Drivers;

use App\Services\AI\AiResult;
use Illuminate\Support\Facades\Http;

class AnthropicDriver implements AiDriver
{
    public function name(): string
    {
        return 'anthropic';
    }

    public function generate(string $system, string $prompt, int $maxTokens): AiResult
    {
        $response = Http::withHeaders([
            'x-api-key' => (string) config('ai.anthropic.key'),
            'anthropic-version' => '2023-06-01',
        ])
            ->timeout((int) config('ai.timeout'))
            ->post((string) config('ai.anthropic.url'), [
                'model' => config('ai.anthropic.model'),
                'max_tokens' => $maxTokens,
                'system' => $system,
                'messages' => [['role' => 'user', 'content' => $prompt]],
            ])
            ->throw()
            ->json();

        $text = collect($response['content'] ?? [])->where('type', 'text')->pluck('text')->implode('');

        return new AiResult($text, (int) ($response['usage']['input_tokens'] ?? 0), (int) ($response['usage']['output_tokens'] ?? 0), $response['model'] ?? null);
    }
}
