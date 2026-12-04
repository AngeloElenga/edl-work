<?php

namespace App\Services\Consent;

use App\Enums\ConsentType;
use App\Exceptions\ApiException;
use App\Models\Consent;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ConsentService
{
    public function record(User $user, ConsentType $type, bool $granted, ?Request $request = null): Consent
    {
        if ($type->isRequired() && ! $granted) {
            throw new ApiException(
                'Ce consentement est obligatoire pour utiliser la plateforme. Pour le retirer, fermez votre compte.',
                'consent_required',
                422,
            );
        }

        $consent = Consent::create([
            'user_id' => $user->id,
            'type' => $type,
            'version' => $type->currentVersion(),
            'granted' => $granted,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 500) : null,
        ]);

        if ($type === ConsentType::Geolocation && ! $granted) {
            // Sans consentement, la position précise est effacée (commune et quartier restent).
            $user->profile()->first()?->forceFill([
                'latitude' => null,
                'longitude' => null,
                'location_updated_at' => null,
            ])->save();
        }

        return $consent;
    }

    /** À l'inscription : CGU et politique de confidentialité acceptées. */
    public function recordRegistration(User $user, Request $request): void
    {
        $this->record($user, ConsentType::Terms, true, $request);
        $this->record($user, ConsentType::Privacy, true, $request);
    }

    /** Dernière décision pour chaque type, indexée par type. */
    public function latest(User $user): Collection
    {
        return Consent::query()
            ->where('user_id', $user->id)
            ->whereIn('id', Consent::query()->selectRaw('max(id)')->where('user_id', $user->id)->groupBy('type'))
            ->get()
            ->keyBy(fn (Consent $consent) => $consent->type->value);
    }

    public function has(User $user, ConsentType $type): bool
    {
        $last = Consent::query()
            ->where('user_id', $user->id)
            ->where('type', $type->value)
            ->latest('id')
            ->first();

        if ($last === null || ! $last->granted) {
            return false;
        }

        // Un document juridique mis à jour doit être accepté à nouveau.
        return $type->currentVersion() === null || $last->version === $type->currentVersion();
    }
}
