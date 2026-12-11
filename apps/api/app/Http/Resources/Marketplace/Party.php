<?php

namespace App\Http\Resources\Marketplace;

use App\Models\Mission;
use App\Models\ServiceReview;
use App\Models\User;

/** Présentation des personnes dans le module Services, selon ce que l'autre partie a le droit de voir. */
final class Party
{
    /** Client d'une mission publique : l'organisation, ou le prénom et l'initiale du particulier. */
    public static function client(Mission $mission): array
    {
        if ($mission->organization_id !== null && $mission->organization) {
            return [
                'type' => 'organization',
                'name' => $mission->organization->name,
                'slug' => $mission->organization->slug,
                'logo_url' => $mission->organization->logoUrl(),
                'verified' => $mission->organization->isVerified(),
                'rating' => null,
            ];
        }

        $client = $mission->client;

        return [
            'type' => 'person',
            'name' => $client ? $client->first_name.' '.mb_substr((string) $client->last_name, 0, 1).'.' : 'Client',
            'avatar_url' => $client?->profile?->avatarUrl(),
            'member_since' => $client?->created_at?->toDateString(),
            'rating' => $client ? self::rating($client, 'client') : null,
        ];
    }

    /** Personne identifiée (parties d'un contrat, prestataires de l'annuaire). */
    public static function user(?User $user, bool $withContact = false): ?array
    {
        if ($user === null) {
            return null;
        }

        return array_filter([
            'edl_id' => $user->edl_id,
            'full_name' => $user->full_name,
            'avatar_url' => $user->relationLoaded('profile') ? $user->profile?->avatarUrl() : null,
            'trust_level' => $user->trust_level->value,
            // Coordonnées vérifiées, partagées seulement entre les parties d'un contrat en cours.
            'phone' => $withContact && $user->phone_verified_at ? $user->phone : null,
            'email' => $withContact && $user->email_verified_at ? $user->email : null,
        ], fn ($value) => $value !== null);
    }

    /** @return array{average: ?float, count: int} */
    public static function rating(User $user, string $role): array
    {
        $query = ServiceReview::where('subject_id', $user->id)->where('subject_role', $role)->visible();

        return ['average' => ($avg = (clone $query)->avg('rating')) !== null ? round((float) $avg, 1) : null, 'count' => $query->count()];
    }
}
