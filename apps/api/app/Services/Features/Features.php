<?php

namespace App\Services\Features;

use App\Enums\FeatureMode;
use App\Models\FeatureFlag;
use App\Models\FeatureFlagTarget;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

/**
 * Interrupteurs de fonctionnalités.
 *
 *   Features::enabled('ai_matching', $user)
 *
 * - off   : personne
 * - pilot : comptes pilotes choisis + équipe EDL (pour tester)
 * - on    : tout le monde
 *
 * L'état est mis en cache et rechargé dès qu'un interrupteur change.
 */
class Features
{
    private const CACHE_KEY = 'features:state';

    /** Liste des fonctionnalités connues (config/features.php). */
    public function catalog(): array
    {
        return config('features', []);
    }

    public function exists(string $key): bool
    {
        return array_key_exists($key, $this->catalog());
    }

    public function mode(string $key): FeatureMode
    {
        $this->ensureExists($key);

        $stored = $this->state()['modes'][$key] ?? null;

        return FeatureMode::from($stored ?? $this->catalog()[$key]['default']);
    }

    public function enabled(string $key, ?User $user = null): bool
    {
        return match ($this->mode($key)) {
            FeatureMode::On => true,
            FeatureMode::Off => false,
            FeatureMode::Pilot => $user !== null && ($user->isStaff() || $this->isTarget($key, $user)),
        };
    }

    /** État de toutes les fonctionnalités pour un visiteur ou un utilisateur (pour les menus du frontend). */
    public function forUser(?User $user): array
    {
        $result = [];

        foreach (array_keys($this->catalog()) as $key) {
            $result[$key] = $this->enabled($key, $user);
        }

        return $result;
    }

    public function setMode(string $key, FeatureMode $mode, ?User $by = null): void
    {
        $this->ensureExists($key);

        FeatureFlag::updateOrCreate(['key' => $key], ['mode' => $mode, 'updated_by' => $by?->id]);
        $this->flush();
    }

    public function addTarget(string $key, User $user, ?User $by = null): void
    {
        $this->ensureExists($key);

        FeatureFlagTarget::firstOrCreate(
            ['feature_key' => $key, 'target_type' => FeatureFlagTarget::TYPE_USER, 'target_id' => $user->id],
            ['added_by' => $by?->id],
        );
        $this->flush();
    }

    public function removeTarget(string $key, User $user): void
    {
        $this->ensureExists($key);

        FeatureFlagTarget::query()
            ->where('feature_key', $key)
            ->where('target_type', FeatureFlagTarget::TYPE_USER)
            ->where('target_id', $user->id)
            ->delete();
        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private function isTarget(string $key, User $user): bool
    {
        return in_array($user->id, $this->state()['targets'][$key] ?? [], true);
    }

    private function state(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function () {
            $targets = [];

            FeatureFlagTarget::query()
                ->where('target_type', FeatureFlagTarget::TYPE_USER)
                ->get(['feature_key', 'target_id'])
                ->each(function (FeatureFlagTarget $target) use (&$targets) {
                    $targets[$target->feature_key][] = (int) $target->target_id;
                });

            return [
                'modes' => FeatureFlag::query()->pluck('mode', 'key')->map(fn ($mode) => $mode instanceof FeatureMode ? $mode->value : $mode)->all(),
                'targets' => $targets,
            ];
        });
    }

    private function ensureExists(string $key): void
    {
        if (! $this->exists($key)) {
            throw new InvalidArgumentException("Fonctionnalité inconnue : {$key}. Ajoutez-la dans config/features.php.");
        }
    }
}
