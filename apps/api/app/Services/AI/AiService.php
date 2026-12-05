<?php

namespace App\Services\AI;

use App\Exceptions\ApiException;
use App\Models\AiRequest;
use App\Models\User;
use App\Services\AI\Drivers\AiDriver;
use App\Services\AI\Drivers\AnthropicDriver;
use App\Services\AI\Drivers\OpenAiDriver;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Point d'entrée unique vers l'IA : choix du fournisseur, plafonds (par jour et par mois),
 * journal des appels, erreurs transformées en message clair. Les modules ne connaissent que ce service.
 */
class AiService
{
    public function available(): bool
    {
        return $this->drivers() !== [];
    }

    /**
     * Demande une réponse au format JSON et la décode.
     *
     * @return array<string, mixed>
     */
    public function json(string $feature, ?User $user, string $system, string $prompt, int $maxTokens = 1500): array
    {
        $result = $this->run($feature, $user, $system."\n\nRéponds uniquement avec un objet JSON valide, sans texte autour ni bloc de code.", $prompt, $maxTokens);
        $text = $result->text;

        // Tolère un éventuel bloc ```json … ``` ou du texte autour de l'objet.
        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        $decoded = $start !== false && $end !== false ? json_decode(substr($text, $start, $end - $start + 1), true) : null;

        if (! is_array($decoded)) {
            throw new ApiException('La réponse de l’assistant est inutilisable. Réessayez.', 'ai_invalid_response', 502);
        }

        return $decoded;
    }

    public function run(string $feature, ?User $user, string $system, string $prompt, int $maxTokens = 1500): AiResult
    {
        $drivers = $this->drivers();
        if ($drivers === []) {
            throw new ApiException('L’assistant n’est pas disponible pour le moment.', 'ai_unavailable', 503);
        }

        $this->ensureWithinLimits($user);

        // Le principal d'abord, puis le secours s'il est configuré. Chaque essai est journalisé.
        foreach ($drivers as $driver) {
            $started = microtime(true);
            $log = ['user_id' => $user?->id, 'feature' => $feature, 'provider' => $driver->name()];

            try {
                $result = $driver->generate($system, $prompt, $maxTokens);
            } catch (Throwable $e) {
                Log::warning('Appel IA échoué', ['feature' => $feature, 'provider' => $driver->name(), 'error' => $e->getMessage()]);
                AiRequest::create($log + ['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 255), 'duration_ms' => $this->elapsed($started)]);

                continue;
            }

            AiRequest::create($log + [
                'model' => $result->model,
                'input_tokens' => $result->inputTokens,
                'output_tokens' => $result->outputTokens,
                'cost_micro_cents' => $this->cost($result->inputTokens, $result->outputTokens),
                'status' => 'ok',
                'duration_ms' => $this->elapsed($started),
            ]);

            return $result;
        }

        throw new ApiException('L’assistant ne répond pas pour le moment. Réessayez dans un instant.', 'ai_unavailable', 503);
    }

    /** @return list<AiDriver> */
    private function drivers(): array
    {
        $names = array_unique(array_filter([config('ai.provider'), config('ai.fallback_provider')]));

        return array_values(array_filter(array_map(fn (string $name) => $this->makeDriver($name), $names)));
    }

    public function makeDriver(string $provider): ?AiDriver
    {
        if (! config("ai.{$provider}.key")) {
            return null;
        }

        return match ($provider) {
            'anthropic' => app(AnthropicDriver::class),
            'openai', 'gemini', 'groq', 'grok' => new OpenAiDriver($provider),
            default => null,
        };
    }

    private function ensureWithinLimits(?User $user): void
    {
        $daily = (int) config('ai.daily_limit_per_user');
        if ($user && $daily > 0 && AiRequest::where('user_id', $user->id)->where('created_at', '>=', now()->startOfDay())->count() >= $daily) {
            throw new ApiException('Vous avez atteint la limite d’utilisation de l’assistant pour aujourd’hui.', 'ai_limit_reached', 429);
        }

        $budget = (int) config('ai.monthly_budget_cents');
        if ($budget > 0 && AiRequest::where('created_at', '>=', now()->startOfMonth())->sum('cost_micro_cents') >= $budget * 1_000_000) {
            throw new ApiException('L’assistant est momentanément indisponible (plafond mensuel atteint).', 'ai_unavailable', 503);
        }
    }

    /** Coût estimé en millionièmes de centime de dollar. */
    private function cost(int $input, int $output): int
    {
        return $input * (int) config('ai.price_per_million.input') + $output * (int) config('ai.price_per_million.output');
    }

    private function elapsed(float $started): int
    {
        return (int) round((microtime(true) - $started) * 1000);
    }
}
