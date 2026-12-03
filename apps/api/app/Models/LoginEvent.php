<?php

namespace App\Models;

use App\Enums\LoginMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoginEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'method', 'successful', 'failure_reason', 'token_id', 'ip_address', 'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'method' => LoginMethod::class,
            'successful' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
