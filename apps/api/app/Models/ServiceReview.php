<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Évaluation croisée après un contrat. Publiée quand les deux parties ont évalué, ou 14 jours après
 * la première évaluation : personne n'évalue en réaction à la note de l'autre.
 */
class ServiceReview extends Model
{
    public const PUBLISH_AFTER_DAYS = 14;

    protected $fillable = ['rating', 'quality', 'timeliness', 'communication', 'comment'];

    protected $attributes = ['quality' => null, 'timeliness' => null, 'communication' => null, 'comment' => null, 'published_at' => null, 'is_hidden' => false];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'quality' => 'integer',
            'timeliness' => 'integer',
            'communication' => 'integer',
            'published_at' => 'datetime',
            'is_hidden' => 'boolean',
        ];
    }

    public function scopeVisible(Builder $query): void
    {
        $query->whereNotNull('published_at')->where('is_hidden', false);
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(User::class, 'subject_id');
    }
}
