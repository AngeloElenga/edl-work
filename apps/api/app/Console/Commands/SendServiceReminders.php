<?php

namespace App\Console\Commands;

use App\Enums\ContractStatus;
use App\Enums\MilestoneStatus;
use App\Models\ContractMilestone;
use App\Notifications\ServiceNotification;
use App\Services\Marketplace\ReviewService;
use Illuminate\Console\Command;

/**
 * Rappels du module Services, une fois par jour :
 * livraisons en attente de validation depuis 7 jours (client), jalons dus demain (prestataire),
 * publication des avis restés seuls depuis 14 jours.
 */
class SendServiceReminders extends Command
{
    protected $signature = 'services:remind';

    protected $description = 'Rappels des contrats de prestation et publication des avis en attente';

    public function handle(ReviewService $reviews): int
    {
        $sent = 0;

        ContractMilestone::query()
            ->where('status', MilestoneStatus::Submitted->value)
            ->where('submitted_at', '<=', now()->subDays(7))
            ->where(fn ($q) => $q->whereNull('reminded_at')->orWhere('reminded_at', '<=', now()->subDays(7)))
            ->whereHas('contract', fn ($q) => $q->where('status', ContractStatus::Active->value))
            ->with('contract.client')
            ->get()
            ->each(function (ContractMilestone $milestone) use (&$sent) {
                $milestone->forceFill(['reminded_at' => now()])->save();
                $milestone->contract->client?->notify(new ServiceNotification(ServiceNotification::REVIEW_PENDING, $milestone));
                $sent++;
            });

        ContractMilestone::query()
            ->whereIn('status', [MilestoneStatus::Pending->value, MilestoneStatus::InProgress->value, MilestoneStatus::RevisionRequested->value])
            ->whereDate('due_on', now()->addDay()->toDateString())
            ->whereHas('contract', fn ($q) => $q->where('status', ContractStatus::Active->value))
            ->with('contract.provider')
            ->get()
            ->each(function (ContractMilestone $milestone) use (&$sent) {
                $milestone->contract->provider?->notify(new ServiceNotification(ServiceNotification::MILESTONE_DUE, $milestone));
                $sent++;
            });

        $published = $reviews->publishDue();
        $this->info("{$sent} rappel(s) envoyé(s), {$published} avis publié(s).");

        return self::SUCCESS;
    }
}
