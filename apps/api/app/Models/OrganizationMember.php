<?php

namespace App\Models;

use App\Enums\OrganizationRole;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class OrganizationMember extends Pivot
{
    protected $table = 'organization_members';

    public $incrementing = true;

    protected $fillable = ['organization_id', 'user_id', 'role', 'invited_by'];

    protected function casts(): array
    {
        return ['role' => OrganizationRole::class];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
