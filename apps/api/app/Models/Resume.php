<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** CV déposé par un candidat : disque privé, jamais d'URL publique. */
class Resume extends Model
{
    protected $fillable = ['user_id', 'title', 'path', 'original_name', 'mime_type', 'size', 'is_default'];

    protected $hidden = ['path'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean', 'size' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
