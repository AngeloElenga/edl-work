<?php

namespace App\Models;

use App\Enums\CertificateType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** Attestation vérifiable publiquement par son code (QR), révocable par l'organisme (§D.8). */
class Certificate extends Model
{
    protected $fillable = [];

    protected $hidden = ['id'];

    protected $attributes = [
        'result' => null,
        'issued_by' => null,
        'revoked_at' => null,
        'revoked_by' => null,
        'revoke_reason' => null,
    ];

    protected static function booted(): void
    {
        static::creating(function (Certificate $certificate): void {
            $certificate->code ??= self::newCode();
        });
    }

    /** Code lisible sans caractères ambigus (0/O, 1/I) : ATT-XXXX-XXXX. */
    public static function newCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $chars = '';
            for ($i = 0; $i < 8; $i++) {
                $chars .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $code = 'ATT-'.substr($chars, 0, 4).'-'.substr($chars, 4);
        } while (self::where('code', $code)->exists());

        return $code;
    }

    public static function normalizeCode(string $code): string
    {
        $clean = Str::upper(preg_replace('/[^A-Za-z0-9]/', '', $code));
        if (str_starts_with($clean, 'ATT')) {
            $clean = substr($clean, 3);
        }

        return strlen($clean) === 8 ? 'ATT-'.substr($clean, 0, 4).'-'.substr($clean, 4) : $code;
    }

    protected function casts(): array
    {
        return [
            'type' => CertificateType::class,
            'issued_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function isValid(): bool
    {
        return $this->revoked_at === null;
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class)->withTrashed();
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
