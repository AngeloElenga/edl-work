<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\LoginEvent */
class LoginEventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'method' => $this->method->value,
            'successful' => $this->successful,
            'failure_reason' => $this->failure_reason,
            'ip_address' => $this->ip_address,
            'user_agent' => $this->user_agent,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
