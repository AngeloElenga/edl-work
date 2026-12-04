<?php

namespace App\Services\Auth;

use App\Exceptions\ApiException;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Support\Totp;
use Illuminate\Support\Str;

/**
 * Double authentification par application (cahier §2.3, §6.2).
 * Obligatoire pour l'équipe EDL, facultative pour les autres comptes.
 */
class TwoFactorService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** Étape 1 : génère un secret non encore actif et l'adresse à afficher en QR code. */
    public function start(User $user): array
    {
        if ($user->hasTwoFactorEnabled()) {
            throw new ApiException('La double authentification est déjà activée.', 'mfa_already_enabled', 409);
        }

        $secret = Totp::generateSecret();
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_last_step' => null,
        ])->save();

        $account = $user->email ?? $user->phone ?? $user->edl_id;

        return [
            'secret' => $secret,
            'otpauth_uri' => Totp::provisioningUri($secret, $account, (string) config('edl.mfa.issuer')),
        ];
    }

    /** Étape 2 : le premier code valide active la protection. Retourne les codes de secours (affichés une seule fois). */
    public function confirm(User $user, string $code): array
    {
        if ($user->hasTwoFactorEnabled()) {
            throw new ApiException('La double authentification est déjà activée.', 'mfa_already_enabled', 409);
        }

        if ($user->two_factor_secret === null) {
            throw new ApiException('Commencez par générer un secret.', 'mfa_not_started', 422);
        }

        $this->verifyTotp($user, $code);

        $codes = $this->newRecoveryCodes($user);
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();

        $this->audit->log('mfa.enabled', $user, $user);

        return $codes;
    }

    public function disable(User $user, string $code): void
    {
        if ($user->isStaff()) {
            throw new ApiException('La double authentification est obligatoire pour l’équipe d’administration.', 'mfa_required_for_staff', 403);
        }

        $this->ensureEnabled($user);
        $this->verifyAny($user, $code);

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null,
        ])->save();

        $this->audit->log('mfa.disabled', $user, $user);
    }

    public function regenerateRecoveryCodes(User $user, string $code): array
    {
        $this->ensureEnabled($user);
        $this->verifyTotp($user, $code);

        $codes = $this->newRecoveryCodes($user);
        $this->audit->log('mfa.recovery_codes_regenerated', $user, $user);

        return $codes;
    }

    /** Vérifie un code de l'application OU un code de secours (consommé). */
    public function verifyAny(User $user, string $code): void
    {
        $code = trim($code);

        if (preg_match('/^\d{6}$/', preg_replace('/\s+/', '', $code))) {
            $this->verifyTotp($user, $code);

            return;
        }

        $this->useRecoveryCode($user, $code);
    }

    private function verifyTotp(User $user, string $code): void
    {
        $step = Totp::verify((string) $user->two_factor_secret, $code);

        // Un code déjà utilisé (même pas de temps ou antérieur) est refusé.
        if ($step === null || ($user->two_factor_last_step !== null && $step <= $user->two_factor_last_step)) {
            throw new ApiException('Code de l’application incorrect ou déjà utilisé.', 'mfa_invalid', 422);
        }

        $user->forceFill(['two_factor_last_step' => $step])->save();
    }

    private function useRecoveryCode(User $user, string $code): void
    {
        $hash = $this->hashRecoveryCode($code);
        $codes = $user->two_factor_recovery_codes ?? [];
        $index = array_search($hash, $codes, true);

        if ($index === false) {
            throw new ApiException('Code de secours incorrect ou déjà utilisé.', 'mfa_invalid', 422);
        }

        unset($codes[$index]);
        $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

        $this->audit->log('mfa.recovery_code_used', $user, $user, newValues: ['remaining' => count($codes)]);
    }

    private function newRecoveryCodes(User $user): array
    {
        $plain = collect(range(1, (int) config('edl.mfa.recovery_codes')))
            ->map(fn () => Str::upper(Str::random(5)).'-'.Str::upper(Str::random(5)))
            ->all();

        $user->forceFill([
            'two_factor_recovery_codes' => array_map(fn ($c) => $this->hashRecoveryCode($c), $plain),
        ])->save();

        return $plain;
    }

    private function hashRecoveryCode(string $code): string
    {
        return hash_hmac('sha256', strtoupper(trim($code)), (string) config('app.key'));
    }

    private function ensureEnabled(User $user): void
    {
        if (! $user->hasTwoFactorEnabled()) {
            throw new ApiException('La double authentification n’est pas activée.', 'mfa_not_enabled', 422);
        }
    }
}
