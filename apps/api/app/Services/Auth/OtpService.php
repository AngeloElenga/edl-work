<?php

namespace App\Services\Auth;

use App\Enums\OtpPurpose;
use App\Exceptions\ApiException;
use App\Models\OtpCode;
use App\Models\User;
use App\Notifications\OtpCodeNotification;
use App\Support\Identifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Émission et vérification des codes à usage unique.
 *
 * - Code à 6 chiffres, stocké sous forme d'empreinte HMAC uniquement.
 * - Expiration courte, nombre d'essais limité, un seul code actif à la fois.
 * - Délai minimal entre deux envois et plafond horaire par destinataire.
 */
class OtpService
{
    /**
     * Envoie un nouveau code. Retourne le code en clair (utilisé uniquement
     * pour l'exposer en environnement local ; jamais journalisé ni stocké).
     */
    public function send(OtpPurpose $purpose, Identifier $to, ?User $user = null, ?string $ip = null): string
    {
        $this->ensureCanSend($purpose, $to);

        $code = $this->generateCode();
        $ttl = (int) config('edl.otp.ttl_minutes');

        DB::transaction(function () use ($purpose, $to, $user, $ip, $code, $ttl) {
            // Un nouveau code invalide les précédents pour le même usage.
            OtpCode::query()
                ->where('destination', $to->value)
                ->where('purpose', $purpose->value)
                ->whereNull('consumed_at')
                ->where('expires_at', '>', now())
                ->update(['expires_at' => now()]);

            OtpCode::create([
                'user_id' => $user?->getKey(),
                'purpose' => $purpose,
                'channel' => $to->channel(),
                'destination' => $to->value,
                'code_hash' => $this->hash($code),
                'expires_at' => now()->addMinutes($ttl),
                'ip_address' => $ip,
            ]);
        });

        $route = $to->isEmail() ? 'mail' : 'sms';
        Notification::route($route, $to->value)
            ->notify(new OtpCodeNotification($code, $purpose, $to->channel(), $ttl));

        return $code;
    }

    /**
     * Vérifie et consomme un code. Lève une ApiException si le code est invalide,
     * expiré ou si le nombre d'essais est épuisé.
     */
    public function verify(OtpPurpose $purpose, Identifier $to, string $code, ?User $for = null): OtpCode
    {
        $maxAttempts = (int) config('edl.otp.max_attempts');

        // La transaction enregistre l'essai (réussi ou non) ; l'erreur éventuelle
        // est levée après validation, sinon le compteur d'essais serait annulé.
        [$otp, $error] = DB::transaction(function () use ($purpose, $to, $code, $maxAttempts, $for) {
            $otp = OtpCode::query()
                ->where('destination', $to->value)
                ->where('purpose', $purpose->value)
                ->whereNull('consumed_at')
                ->where('expires_at', '>', now())
                ->when($for !== null, fn ($query) => $query->where('user_id', $for->id))
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($otp === null) {
                return [null, 'invalid'];
            }

            if ($otp->attempts >= $maxAttempts) {
                return [$otp, 'locked'];
            }

            if (! hash_equals($otp->code_hash, $this->hash(trim($code)))) {
                $otp->increment('attempts');

                return [$otp, $otp->attempts >= $maxAttempts ? 'locked' : 'wrong'];
            }

            $otp->forceFill(['consumed_at' => now()])->save();

            return [$otp, null];
        });

        if ($error === 'invalid') {
            throw new ApiException('Ce code est invalide ou a expiré. Demandez un nouveau code.', 'otp_invalid', 422);
        }

        if ($error === 'locked') {
            throw new ApiException('Trop d’essais. Demandez un nouveau code.', 'otp_locked', 422);
        }

        if ($error === 'wrong') {
            $remaining = $maxAttempts - $otp->attempts;
            $message = "Code incorrect. Il vous reste {$remaining} essai(s).";

            throw new ApiException($message, 'otp_invalid', 422, ['code' => [$message]]);
        }

        return $otp;
    }

    private function ensureCanSend(OtpPurpose $purpose, Identifier $to): void
    {
        $cooldown = (int) config('edl.otp.resend_cooldown_seconds');

        $last = OtpCode::query()
            ->where('destination', $to->value)
            ->where('purpose', $purpose->value)
            ->latest('id')
            ->first();

        if ($last !== null && $last->created_at->gt(now()->subSeconds($cooldown))) {
            $wait = max(1, $cooldown - (int) $last->created_at->diffInSeconds(now(), true));

            throw new ApiException(
                "Veuillez patienter {$wait} seconde(s) avant de demander un nouveau code.",
                'otp_cooldown',
                429,
                headers: ['Retry-After' => (string) $wait],
            );
        }

        $sentLastHour = OtpCode::query()
            ->where('destination', $to->value)
            ->where('created_at', '>', now()->subHour())
            ->count();

        if ($sentLastHour >= (int) config('edl.otp.max_per_hour')) {
            throw new ApiException(
                'Trop de codes demandés. Réessayez dans une heure.',
                'otp_limit_reached',
                429,
                headers: ['Retry-After' => '3600'],
            );
        }
    }

    private function generateCode(): string
    {
        $length = (int) config('edl.otp.length');

        return str_pad((string) random_int(0, (10 ** $length) - 1), $length, '0', STR_PAD_LEFT);
    }

    private function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }
}
