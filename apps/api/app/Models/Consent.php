<?php

namespace App\Models;

use App\Enums\ConsentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Une ligne par décision (accord ou retrait). Jamais modifiée ni supprimée.
 */
class Consent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'type', 'version', 'granted', 'ip_address', 'user_agent'];

    protected function casts(): array
    {
        return [
            'type' => ConsentType::class,
            'granted' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Un consentement enregistré ne peut pas être modifié.'));
        static::deleting(fn () => throw new \LogicException('Un consentement enregistré ne peut pas être supprimé.'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
