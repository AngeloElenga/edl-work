<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeatureFlagTarget extends Model
{
    public const TYPE_USER = 'user';

    protected $fillable = ['feature_key', 'target_type', 'target_id', 'added_by'];
}
