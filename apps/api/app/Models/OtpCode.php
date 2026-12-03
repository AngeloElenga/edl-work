<?php

namespace App\Models;

use App\Enums\OtpChannel;
use App\Enums\OtpPurpose;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OtpCode extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'purpose', 'channel', 'destination', 'code_hash',
        'attempts', 'expires_at', 'consumed_at', 'ip_address',
    ];

    protected $hidden = ['code_hash'];

    protected $attributes = [
        'user_id' => null,
        'attempts' => 0,
        'consumed_at' => null,
        'ip_address' => null,
    ];

    protected function casts(): array
    {
        return [
            'purpose' => OtpPurpose::class,
            'channel' => OtpChannel::class,
            'attempts' => 'integer',
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
