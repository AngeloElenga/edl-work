<?php

namespace App\Http\Resources\Marketplace;

use Illuminate\Http\Request;

/**
 * Page publique d'une mission. $viewer précise la situation du visiteur connecté (devis, invitation, raison d'un blocage).
 *
 * @mixin \App\Models\Mission
 */
class MissionResource extends MissionCardResource
{
    public ?array $viewer = null;

    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'description' => $this->description,
            'deliverables' => $this->deliverables,
            'duration_days' => $this->duration_days,
            'visibility' => $this->visibility,
            'quartier' => $this->workplace->value === 'remote' ? null : (($this->relationLoaded('quartier') ? $this->quartier?->name : null) ?? $this->quartier_name),
            'attachments' => $this->relationLoaded('attachments') ? $this->attachments->map(fn ($file) => ['id' => $file->id, 'name' => $file->name, 'size' => $file->size])->values() : [],
            'viewer' => $this->viewer,
        ];
    }

    public function withViewer(?array $viewer): static
    {
        $this->viewer = $viewer;

        return $this;
    }
}
