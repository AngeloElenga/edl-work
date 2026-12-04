<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\OrganizationMember */
class OrganizationMemberResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'user_id' => $this->user->public_id,
            'edl_id' => $this->user->edl_id,
            'full_name' => $this->user->full_name,
            'avatar_url' => $this->user->profile?->avatarUrl(),
            'role' => $this->role->value,
            'role_label' => $this->role->label(),
            'joined_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
