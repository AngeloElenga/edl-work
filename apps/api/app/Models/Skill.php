<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Skill extends Model
{
    protected $fillable = ['name', 'slug'];

    /** Retrouve une compétence par son nom (sans tenir compte des accents ni de la casse) ou la crée. */
    public static function findOrCreateByName(string $name): self
    {
        $name = trim(preg_replace('/\s+/', ' ', $name));

        return self::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
    }
}
