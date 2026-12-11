<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Message ou preuve déposé dans un litige, par une partie ou par la médiation. */
class DisputeMessage extends Model
{
    protected $fillable = ['user_id', 'is_mediator', 'body', 'file_path', 'file_name'];

    protected $hidden = ['file_path'];

    protected $attributes = ['user_id' => null, 'is_mediator' => false, 'file_path' => null, 'file_name' => null];

    protected function casts(): array
    {
        return ['is_mediator' => 'boolean'];
    }

    public function dispute(): BelongsTo
    {
        return $this->belongsTo(Dispute::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
