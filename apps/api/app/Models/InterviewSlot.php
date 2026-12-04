<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InterviewSlot extends Model
{
    protected $fillable = ['interview_id', 'starts_at'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime'];
    }
}
