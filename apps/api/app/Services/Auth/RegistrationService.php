<?php

namespace App\Services\Auth;

use App\Enums\OtpPurpose;
use App\Exceptions\ApiException;
use App\Models\User;
use App\Support\Identifier;
use Illuminate\Support\Facades\DB;

/**
 * Inscription (cahier §A.1) : téléphone ou e-mail, profils choisis, CGU acceptées,
 * détection des doublons, puis envoi d'un code de vérification.
 *
 * Le compte n'obtient aucun jeton tant que son identifiant n'est pas vérifié.
 * Un compte jamais vérifié peut être repris par une nouvelle inscription sur
 * le même identifiant (inscription abandonnée), sans risque : seul le détenteur
 * réel du téléphone ou de l'e-mail recevra le code.
 */
class RegistrationService
{
    public function __construct(private readonly OtpService $otp) {}

    /**
     * @param  array{first_name: string, last_name: string, email?: ?string, phone?: ?string, password?: ?string, profiles: list<string>}  $data
     * @return array{user: User, identifier: Identifier, code: string}
     */
    public function register(array $data, ?string $ip = null): array
    {
        $email = ! empty($data['email']) ? Identifier::email($data['email']) : null;
        $phone = ! empty($data['phone']) ? Identifier::parse($data['phone']) : null;

        $user = DB::transaction(function () use ($data, $email, $phone) {
            $existing = $this->findExisting($email, $phone);

            $user = $existing ?? new User;
            $user->fill([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $email?->value,
                'phone' => $phone?->value,
                'password' => $data['password'] ?? null,
            ]);
            $user->forceFill(['terms_accepted_at' => now()])->save();
            $user->syncRoles($data['profiles']);

            return $user;
        });

        // Le téléphone est le canal principal à Kinshasa ; l'e-mail sinon.
        $identifier = $phone ?? $email;
        $code = $this->otp->send(OtpPurpose::Verification, $identifier, $user, $ip);

        return ['user' => $user, 'identifier' => $identifier, 'code' => $code];
    }

    /**
     * Retourne un compte non vérifié à reprendre, ou null.
     * Lève une erreur 409 si l'e-mail ou le téléphone appartient à un compte vérifié.
     */
    private function findExisting(?Identifier $email, ?Identifier $phone): ?User
    {
        $byEmail = $email ? User::withTrashed()->where('email', $email->value)->lockForUpdate()->first() : null;
        $byPhone = $phone ? User::withTrashed()->where('phone', $phone->value)->lockForUpdate()->first() : null;

        $errors = [];

        if ($byEmail && $this->isClaimed($byEmail)) {
            $errors['email'] = ['Un compte existe déjà avec cette adresse e-mail. Connectez-vous ou réinitialisez votre mot de passe.'];
        }

        if ($byPhone && $this->isClaimed($byPhone)) {
            $errors['phone'] = ['Un compte existe déjà avec ce numéro. Connectez-vous ou réinitialisez votre mot de passe.'];
        }

        if ($byEmail && $byPhone && ! $byEmail->is($byPhone)) {
            $errors['phone'] ??= ['Ce numéro est déjà associé à une autre inscription en cours.'];
        }

        if ($errors !== []) {
            throw new ApiException('Un compte existe déjà avec ces coordonnées.', 'account_exists', 409, $errors);
        }

        return $byEmail ?? $byPhone;
    }

    /** Un compte est « pris » dès qu'une coordonnée est vérifiée, ou s'il a été supprimé. */
    private function isClaimed(User $user): bool
    {
        return $user->trashed()
            || $user->email_verified_at !== null
            || $user->phone_verified_at !== null;
    }
}
