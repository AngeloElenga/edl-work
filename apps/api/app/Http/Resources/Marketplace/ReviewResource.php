<?php

namespace App\Http\Resources\Marketplace;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\ServiceReview */
class ReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $author = $this->relationLoaded('author') ? $this->author : null;

        return [
            'id' => $this->id,
            'rating' => $this->rating,
            'quality' => $this->quality,
            'timeliness' => $this->timeliness,
            'communication' => $this->communication,
            'comment' => $this->comment,
            'subject_role' => $this->subject_role,
            'author' => $author ? $author->first_name.' '.mb_substr((string) $author->last_name, 0, 1).'.' : null,
            'contract_title' => $this->relationLoaded('contract') ? $this->contract?->title : null,
            'published' => $this->published_at !== null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
