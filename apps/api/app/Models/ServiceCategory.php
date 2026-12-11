<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** Catégorie de prestations (cahier §C.1), administrable. */
class ServiceCategory extends Model
{
    protected $fillable = ['name', 'icon', 'position', 'is_active'];

    protected $attributes = ['icon' => null, 'position' => 0, 'is_active' => true];

    protected static function booted(): void
    {
        static::saving(function (ServiceCategory $category): void {
            if ($category->slug === null || $category->isDirty('name')) {
                $base = Str::slug($category->name);
                $slug = $base;
                $i = 2;
                while (self::where('slug', $slug)->whereKeyNot($category->id)->exists()) {
                    $slug = $base.'-'.$i++;
                }
                $category->slug = $slug;
            }
        });
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'position' => 'integer'];
    }

    public function missions(): HasMany
    {
        return $this->hasMany(Mission::class, 'category_id');
    }
}
