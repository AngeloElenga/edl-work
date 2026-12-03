<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Enregistre les opérations administratives sensibles (cahier §L.6) :
 * qui, quoi, quand, sur quel objet, valeurs avant/après et motif.
 */
class AuditLogger
{
    /** Champs jamais écrits dans le journal. */
    private const REDACTED = ['password', 'remember_token', 'token', 'otp', 'code', 'secret'];

    public function __construct(private readonly ?Request $request = null) {}

    public function log(
        string $action,
        ?Model $subject = null,
        ?User $actor = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $reason = null,
    ): AuditLog {
        $actor ??= $this->request?->user();

        return AuditLog::create([
            'actor_id' => $actor?->getKey(),
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'old_values' => $this->redact($oldValues),
            'new_values' => $this->redact($newValues),
            'reason' => $reason,
            'ip_address' => $this->request?->ip(),
            'user_agent' => $this->request ? mb_substr((string) $this->request->userAgent(), 0, 500) : null,
        ]);
    }

    private function redact(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        foreach ($values as $key => $value) {
            if (in_array(strtolower((string) $key), self::REDACTED, true)) {
                $values[$key] = '[masqué]';
            }
        }

        return $values;
    }
}
