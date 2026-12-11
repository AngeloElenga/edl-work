<?php

namespace App\Services\Marketplace;

use App\Enums\ContractStatus;
use App\Exceptions\ApiException;
use App\Models\Contract;
use App\Models\ServiceReview;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Évaluations croisées après un contrat (cahier §8 phase 3). Publication quand les deux parties ont évalué,
 * ou après 14 jours : personne n'évalue en réaction à la note de l'autre.
 */
class ReviewService
{
    public const WINDOW_DAYS = 60;

    public function submit(Contract $contract, User $author, array $data): ServiceReview
    {
        $ended = $contract->completed_at ?? $contract->cancelled_at;
        $eligible = $contract->status === ContractStatus::Completed
            || ($contract->status === ContractStatus::Cancelled && $contract->started_at !== null);

        if (! $eligible) {
            throw new ApiException('L’évaluation s’ouvre à la fin du contrat.', 'invalid_status', 422);
        }

        if ($ended !== null && $ended->lt(now()->subDays(self::WINDOW_DAYS))) {
            throw new ApiException('Le délai pour évaluer ce contrat (60 jours) est dépassé.', 'too_late', 422);
        }

        if (ServiceReview::where('contract_id', $contract->id)->where('author_id', $author->id)->exists()) {
            throw new ApiException('Vous avez déjà évalué ce contrat.', 'already_reviewed', 409);
        }

        $provider = $contract->isProvider($author);
        $review = DB::transaction(function () use ($contract, $author, $data, $provider) {
            $review = new ServiceReview($data);
            $review->forceFill([
                'contract_id' => $contract->id,
                'author_id' => $author->id,
                'subject_id' => $provider ? $contract->client_id : $contract->provider_id,
                'subject_role' => $provider ? 'client' : 'provider',
            ])->save();

            // Les deux avis sont là : ils paraissent ensemble.
            $other = ServiceReview::where('contract_id', $contract->id)->where('author_id', '!=', $author->id)->lockForUpdate()->first();
            if ($other !== null) {
                ServiceReview::where('contract_id', $contract->id)->whereNull('published_at')->update(['published_at' => now()]);
            }

            return $review->refresh();
        });

        $contract->provider->providerProfile?->refreshReputation();

        return $review;
    }

    /** Publie les avis restés seuls plus de 14 jours. */
    public function publishDue(): int
    {
        $ids = ServiceReview::whereNull('published_at')->where('created_at', '<=', now()->subDays(ServiceReview::PUBLISH_AFTER_DAYS))->pluck('id');
        if ($ids->isEmpty()) {
            return 0;
        }

        ServiceReview::whereIn('id', $ids)->update(['published_at' => now()]);
        $providers = ServiceReview::whereIn('id', $ids)->where('subject_role', 'provider')->pluck('subject_id')->unique();
        User::whereIn('id', $providers)->with('providerProfile')->get()->each(fn (User $user) => $user->providerProfile?->refreshReputation());

        return $ids->count();
    }
}
