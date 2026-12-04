<?php

namespace App\Http\Controllers\Api\V1\Me;

use App\Enums\OtpPurpose;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\CurrentUserResource;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Rules\ValidPhoneNumber;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\OtpDebug;
use App\Services\Auth\OtpService;
use App\Services\Auth\UserLookup;
use App\Support\Identifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Ajout, vérification ou changement de l'e-mail et du téléphone.
 * La nouvelle coordonnée n'est enregistrée qu'après saisie du code reçu dessus.
 */
class ContactController extends Controller
{
    public function __construct(private readonly OtpService $otp) {}

    public function request(Request $request, string $type): JsonResponse
    {
        $identifier = $this->validated($request, $type);
        $user = $request->user();

        if ($user->{$identifier->column()} === $identifier->value && UserLookup::isVerified($user, $identifier)) {
            throw new ApiException('Cette coordonnée est déjà vérifiée sur votre compte.', 'already_verified', 422);
        }

        $this->ensureAvailable($identifier, $user);

        $code = $this->otp->send(OtpPurpose::ContactChange, $identifier, $user, $request->ip());

        return ApiResponse::success([
            'destination' => $identifier->masked(),
            'expires_in' => (int) config('edl.otp.ttl_minutes') * 60,
            ...OtpDebug::payload($code),
        ], 'Un code de vérification a été envoyé.');
    }

    public function verify(Request $request, string $type, AuditLogger $audit): JsonResponse
    {
        $identifier = $this->validated($request, $type, withCode: true);
        $user = $request->user();

        $this->otp->verify(OtpPurpose::ContactChange, $identifier, $request->string('code')->toString(), $user);

        DB::transaction(function () use ($user, $identifier, $audit) {
            $this->ensureAvailable($identifier, $user, lock: true);

            $old = $user->{$identifier->column()};
            $user->{$identifier->column()} = $identifier->value;
            $user->forceFill([$identifier->verifiedColumn() => now()]);
            UserLookup::markVerified($user, $identifier);


            if ($old !== null && $old !== $identifier->value) {
                $audit->log('contact.changed', $user, $user, [$identifier->column() => $old], [$identifier->column() => $identifier->value]);
            }
        });

        return ApiResponse::success(
            new CurrentUserResource($user->fresh()->load('roles.permissions', 'permissions')),
            $identifier->isEmail() ? 'Adresse e-mail vérifiée.' : 'Numéro de téléphone vérifié.',
        );
    }

    private function validated(Request $request, string $type, bool $withCode = false): Identifier
    {
        $rules = match ($type) {
            'email' => ['required', 'string', 'email:rfc', 'max:191'],
            'phone' => ['required', 'string', 'max:25', new ValidPhoneNumber],
            default => throw new ApiException('Type de coordonnée inconnu.', 'not_found', 404),
        };

        $request->validate([
            'value' => $rules,
            ...($withCode ? ['code' => ['required', 'string', 'regex:/^\d{6}$/']] : []),
        ], ['code.regex' => 'Le code doit contenir 6 chiffres.']);

        return $type === 'email'
            ? Identifier::email($request->string('value')->toString())
            : Identifier::parse($request->string('value')->toString());
    }

    /**
     * Refuse une coordonnée appartenant à un autre compte vérifié.
     * Si elle n'est tenue que par une inscription jamais vérifiée, elle lui est retirée
     * au moment de la vérification (seul le vrai détenteur reçoit le code).
     */
    private function ensureAvailable(Identifier $identifier, User $user, bool $lock = false): void
    {
        $holder = User::withTrashed()
            ->where($identifier->column(), $identifier->value)
            ->whereKeyNot($user->id)
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->first();

        if ($holder === null) {
            return;
        }

        $claimed = $holder->trashed() || $holder->email_verified_at !== null || $holder->phone_verified_at !== null;

        if ($claimed) {
            throw new ApiException(
                $identifier->isEmail() ? 'Cette adresse e-mail est déjà utilisée par un autre compte.' : 'Ce numéro est déjà utilisé par un autre compte.',
                'contact_taken',
                409,
            );
        }

        if ($lock) {
            $holder->forceFill([$identifier->column() => null])->save();
        }
    }
}
