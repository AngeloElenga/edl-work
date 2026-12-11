<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Fichier livré, stocké en privé : seules les parties du contrat (et la médiation en cas de litige) le téléchargent. */
class DeliverableFile extends Model
{
    protected $fillable = ['path', 'name', 'size'];

    protected $hidden = ['path'];

    protected function casts(): array
    {
        return ['size' => 'integer'];
    }

    public function deliverable(): BelongsTo
    {
        return $this->belongsTo(Deliverable::class);
    }
}
