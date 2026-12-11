<?php

namespace App\Http\Resources;

use App\Enums\PlatformRole;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Vue complète de l'utilisateur connecté, réservée à lui-même.
 *
 * @mixin \App\Models\User
 */
class CurrentUserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $roles = $this->getRoleNames();
        $this->resource->loadMissing('profile');

        return [
            'id' => $this->public_id,
            'edl_id' => $this->edl_id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'email_verified' => $this->email_verified_at !== null,
            'phone_verified' => $this->phone_verified_at !== null,
            'status' => $this->status->value,
            'trust_level' => [
                'level' => $this->trust_level->value,
                'label' => $this->trust_level->label(),
            ],
            'locale' => $this->locale,
            'has_password' => $this->password !== null,
            'avatar_url' => $this->profile?->avatarUrl(),
            'mfa' => [
                'enabled' => $this->hasTwoFactorEnabled(),
                'required' => $this->isStaff(),
            ],
            'profiles' => $roles
                ->filter(fn (string $role) => in_array($role, PlatformRole::values(PlatformRole::selfAssignable()), true))
                ->values(),
            'staff_roles' => $roles
                ->filter(fn (string $role) => in_array($role, PlatformRole::values(PlatformRole::staff()), true))
                ->values(),
            'permissions' => $this->getAllPermissions()->pluck('name')->values(),
            // Ce que le compte peut faire : sert à construire les menus (Laravel vérifie chaque action).
            'capabilities' => [
                'seek_jobs' => $this->canSeekJobs(),
                'recruit' => ! $this->isStaff() && $this->isRecruiterAccount(),
                'teach' => $this->teaches(),
                'provide' => $this->provides(),
                // Publier des missions : tout compte personnel (particulier ou pour son organisation).
                'hire_services' => ! $this->isStaff(),
            ],
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
