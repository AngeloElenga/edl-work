<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\PlatformRole;
use App\Enums\UserStatus;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Gestion des utilisateurs (cahier §L.2) : recherche, fiche, suspension, réactivation, rôles de l'équipe.
 */
class UserAdminController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(UserStatus::class)],
            'role' => ['nullable', Rule::enum(PlatformRole::class)],
        ]);

        $users = User::query()
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = trim($request->string('q')->toString());
                $like = '%'.addcslashes($term, '%_').'%';
                $query->where(fn ($q) => $q
                    ->where('edl_id', strtoupper($term))
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('first_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('role'), fn ($q) => $q->role($request->string('role')->toString()))
            ->with('roles')
            ->latest('id')
            ->paginate(25);

        return response()->json([
            'data' => collect($users->items())->map(fn (User $user) => $this->summary($user))->values(),
            'meta' => ['current_page' => $users->currentPage(), 'last_page' => $users->lastPage(), 'total' => $users->total()],
        ]);
    }

    public function show(User $user): JsonResponse
    {
        $user->load(['roles', 'organizations', 'profile.city', 'profile.commune']);

        return ApiResponse::success([
            ...$this->summary($user),
            'headline' => $user->profile?->headline,
            'city' => $user->profile?->city?->name ?? $user->profile?->locality,
            'commune' => $user->profile?->commune?->name,
            'email_verified' => $user->email_verified_at !== null,
            'phone_verified' => $user->phone_verified_at !== null,
            'mfa_enabled' => $user->hasTwoFactorEnabled(),
            'organizations' => $user->organizations->map(fn ($o) => ['id' => $o->public_id, 'name' => $o->name, 'role' => $o->pivot->role instanceof \BackedEnum ? $o->pivot->role->value : $o->pivot->role])->values(),
            'applications_count' => $user->applications()->count(),
            'login_history' => $user->loginEvents()->latest('id')->limit(20)->get()->map(fn ($e) => [
                'method' => $e->method->value,
                'successful' => $e->successful,
                'failure_reason' => $e->failure_reason,
                'ip_address' => $e->ip_address,
                'at' => $e->created_at?->toIso8601String(),
            ]),
            'sanctions' => AuditLog::query()
                ->where('subject_type', $user->getMorphClass())
                ->where('subject_id', $user->id)
                ->whereIn('action', ['user.suspended', 'user.reactivated', 'user.staff_roles_changed'])
                ->with('actor')
                ->latest('id')
                ->get()
                ->map(fn (AuditLog $log) => [
                    'action' => $log->action,
                    'reason' => $log->reason,
                    'by' => $log->actor?->full_name,
                    'at' => $log->created_at?->toIso8601String(),
                ]),
        ]);
    }

    public function suspend(Request $request, User $user): JsonResponse
    {
        $request->validate(['reason' => ['required', 'string', 'min:10', 'max:1000']], [], ['reason' => 'motif']);

        if ($user->is($request->user())) {
            throw new ApiException('Vous ne pouvez pas suspendre votre propre compte.', 'forbidden', 403);
        }

        if ($user->hasRole(PlatformRole::Admin->value) && ! $request->user()->hasRole(PlatformRole::Admin->value)) {
            throw new ApiException('Seul un administrateur peut suspendre un administrateur.', 'forbidden', 403);
        }

        DB::transaction(function () use ($user) {
            $user->forceFill(['status' => UserStatus::Suspended, 'suspended_at' => now()])->save();
            $user->tokens()->delete(); // déconnecté de tous ses appareils
        });

        $this->audit->log('user.suspended', $user, $request->user(), ['status' => 'active'], ['status' => 'suspended'], $request->string('reason')->toString());

        return ApiResponse::success(null, 'Compte suspendu et déconnecté de tous ses appareils.');
    }

    public function reactivate(Request $request, User $user): JsonResponse
    {
        $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']], [], ['reason' => 'motif']);

        if ($user->status !== UserStatus::Suspended) {
            throw new ApiException('Ce compte n’est pas suspendu.', 'invalid_status', 422);
        }

        $user->forceFill(['status' => UserStatus::Active, 'suspended_at' => null])->save();
        $this->audit->log('user.reactivated', $user, $request->user(), ['status' => 'suspended'], ['status' => 'active'], $request->string('reason')->toString());

        return ApiResponse::success(null, 'Compte réactivé.');
    }

    /** Rôles de l'équipe EDL (permission roles.manage). Les profils fonctionnels ne sont pas touchés. */
    public function updateStaffRoles(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'roles' => ['present', 'array'],
            'roles.*' => ['string', 'distinct', Rule::in(PlatformRole::values(PlatformRole::staff()))],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [], ['reason' => 'motif']);

        $new = $request->input('roles');

        if ($user->is($request->user()) && ! in_array(PlatformRole::Admin->value, $new, true)) {
            throw new ApiException('Vous ne pouvez pas retirer votre propre rôle d’administrateur.', 'forbidden', 403);
        }

        $staff = PlatformRole::values(PlatformRole::staff());
        $old = $user->getRoleNames()->intersect($staff)->values()->all();
        $functional = $user->getRoleNames()->diff($staff)->values()->all();

        $user->syncRoles([...$functional, ...$new]);
        $this->audit->log('user.staff_roles_changed', $user, $request->user(), ['roles' => $old], ['roles' => $new], $request->string('reason')->toString());

        return ApiResponse::success(['staff_roles' => $new], 'Rôles mis à jour. La double authentification sera exigée pour accéder à l’administration.');
    }

    private function summary(User $user): array
    {
        return [
            'id' => $user->public_id,
            'edl_id' => $user->edl_id,
            'full_name' => $user->full_name,
            'email' => $user->email,
            'phone' => $user->phone,
            'status' => $user->status->value,
            'status_label' => $user->status->label(),
            'trust_level' => $user->trust_level->value,
            'roles' => $user->roles->pluck('name')->values(),
            'last_login_at' => $user->last_login_at?->toIso8601String(),
            'created_at' => $user->created_at?->toIso8601String(),
        ];
    }
}
