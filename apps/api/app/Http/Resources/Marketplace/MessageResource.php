<?php

namespace App\Http\Resources\Marketplace;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Message d'un contrat ou d'un litige. Attendu : author.profile. */
class MessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $author = $this->author;

        return [
            'id' => $this->id,
            'system' => $this->user_id === null,
            'mediator' => (bool) ($this->is_mediator ?? false),
            'mine' => $author !== null && (int) $author->id === (int) $request->user()?->id,
            'author' => $author ? ['full_name' => $author->full_name, 'avatar_url' => $author->profile?->avatarUrl()] : null,
            'body' => $this->body,
            'file' => $this->file_name ? ['name' => $this->file_name] : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
