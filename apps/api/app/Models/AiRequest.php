<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Trace d'un appel à l'IA (sans le contenu envoyé). */
class AiRequest extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'feature', 'provider', 'model', 'input_tokens', 'output_tokens', 'cost_micro_cents', 'status', 'error', 'duration_ms'];

    protected $attributes = ['model' => null, 'error' => null, 'input_tokens' => 0, 'output_tokens' => 0, 'cost_micro_cents' => 0, 'duration_ms' => 0];
}
