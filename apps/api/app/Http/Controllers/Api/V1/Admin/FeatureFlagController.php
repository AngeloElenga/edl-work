<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\FeatureMode;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\FeatureFlag;
use App\Models\FeatureFlagTarget;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Features\Features;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Gestion des interrupteurs par l'administration (permission features.manage).
 * Chaque changement est inscrit au journal d'audit avec son motif.
 */
class FeatureFlagController extends Controller
{
    public function __construct(
        private readonly Features $features,
        private readonly AuditLogger $audit,
    ) {}

    public function index(): JsonResponse
    {
        $flags = FeatureFlag::query()->get()->keyBy('key');
        $targetCounts = FeatureFlagTarget::query()
            ->selectRaw('feature_key, count(*) as total')
            ->groupBy('feature_key')
            ->pluck('total', 'feature_key');

        $items = collect($this->features->catalog())->map(function (array $definition, string $key) use ($flags, $targetCounts) {
            $mode = $this->features->mode($key);

            return [
                'key' => $key,
                'label' => $definition['label'],
                'module' => $definition['module'],
                'mode' => $mode->value,
                'mode_label' => $mode->label(),
                'default' => $definition['default'],
                'pilot_accounts' => (int) ($targetCounts[$key] ?? 0),
                'updated_at' => $flags->get($key)?->updated_at?->toIso8601String(),
            ];
        })->values();

        return ApiResponse::success($items);
    }

    public function update(Request $request, string $feature): JsonResponse
    {
        abort_unless($this->features->exists($feature), 404);

        $request->validate([
            'mode' => ['required', Rule::enum(FeatureMode::class)],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [], ['reason' => 'motif']);

        $old = $this->features->mode($feature);
        $new = FeatureMode::from($request->string('mode')->toString());

        $this->features->setMode($feature, $new, $request->user());

        $this->audit->log(
            'feature.mode_changed',
            FeatureFlag::where('key', $feature)->first(),
            $request->user(),
            ['key' => $feature, 'mode' => $old->value],
            ['key' => $feature, 'mode' => $new->value],
            $request->string('reason')->toString(),
        );

        return ApiResponse::success(['key' => $feature, 'mode' => $new->value], 'Fonctionnalité « '.$this->features->catalog()[$feature]['label'].' » : '.mb_strtolower($new->label()).'.');
    }

    public function targets(string $feature): JsonResponse
    {
        abort_unless($this->features->exists($feature), 404);

        $users = User::query()
            ->whereIn('id', FeatureFlagTarget::where('feature_key', $feature)->where('target_type', FeatureFlagTarget::TYPE_USER)->select('target_id'))
            ->orderBy('last_name')
            ->get()
            ->map(fn (User $user) => ['edl_id' => $user->edl_id, 'full_name' => $user->full_name]);

        return ApiResponse::success($users);
    }

    public function addTarget(Request $request, string $feature): JsonResponse
    {
        abort_unless($this->features->exists($feature), 404);
        $request->validate(['edl_id' => ['required', 'string', 'exists:users,edl_id']], [], ['edl_id' => 'EDL-ID']);

        $user = User::where('edl_id', strtoupper($request->string('edl_id')->toString()))->firstOrFail();
        $this->features->addTarget($feature, $user, $request->user());

        $this->audit->log('feature.pilot_added', $user, $request->user(), newValues: ['key' => $feature]);

        return ApiResponse::success(null, $user->full_name.' fait partie du pilote.');
    }

    public function removeTarget(Request $request, string $feature, string $edlId): JsonResponse
    {
        abort_unless($this->features->exists($feature), 404);

        $user = User::where('edl_id', strtoupper($edlId))->firstOrFail();
        $this->features->removeTarget($feature, $user);

        $this->audit->log('feature.pilot_removed', $user, $request->user(), oldValues: ['key' => $feature]);

        return ApiResponse::success(null, $user->full_name.' ne fait plus partie du pilote.');
    }
}
