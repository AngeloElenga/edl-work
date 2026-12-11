<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Échange entre les parties d'un contrat. Sans auteur : événement écrit par la plateforme. Il sert de preuve en cas de litige. */
class ContractMessage extends Model
{
    protected $fillable = ['user_id', 'body', 'file_path', 'file_name'];

    protected $hidden = ['file_path'];

    protected $attributes = ['user_id' => null, 'file_path' => null, 'file_name' => null];

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
