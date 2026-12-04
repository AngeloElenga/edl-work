<?php

namespace App\Models;

use App\Enums\OrganizationDocumentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Justificatif d'une organisation. Stocké sur le disque privé : jamais d'URL publique,
 * téléchargement uniquement par une route qui vérifie les droits.
 */
class OrganizationDocument extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = ['organization_id', 'type', 'path', 'original_name', 'mime_type', 'size', 'uploaded_by'];

    protected $hidden = ['path'];

    protected $attributes = [
        'status' => 'pending',
        'review_note' => null,
        'reviewed_by' => null,
        'reviewed_at' => null,
    ];

    protected function casts(): array
    {
        return [
            'type' => OrganizationDocumentType::class,
            'size' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
