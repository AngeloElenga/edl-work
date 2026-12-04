<?php

namespace App\Models;

use App\Enums\FeatureMode;
use Illuminate\Database\Eloquent\Model;

class FeatureFlag extends Model
{
    protected $fillable = ['key', 'mode', 'updated_by'];

    protected function casts(): array
    {
        return ['mode' => FeatureMode::class];
    }
}
