<?php

namespace App\Console\Commands;

use App\Enums\InterviewStatus;
use App\Models\Interview;
use App\Notifications\InterviewNotification;
use App\Services\Jobs\InterviewService;
use Illuminate\Console\Command;

/** Rappels automatiques aux candidats : la veille (24 h) et 2 h avant l'entretien. */
class SendInterviewReminders extends Command
{
    protected $signature = 'interviews:remind';

    protected $description = 'Envoie les rappels d’entretien (24 h et 2 h avant)';

    public function handle(InterviewService $service): int
    {
        $sent = 0;

        // Fenêtres sans chevauchement : un entretien proche ne reçoit pas deux rappels d'un coup.
        $windows = [
            ['reminder_24h_sent_at', now()->addHours(2), now()->addHours(24)],
            ['reminder_2h_sent_at', now(), now()->addHours(2)],
        ];

        foreach ($windows as [$column, $from, $to]) {
            Interview::query()
                ->where('status', InterviewStatus::Confirmed->value)
                ->whereNull($column)
                ->whereBetween('scheduled_at', [$from, $to])
                ->get()
                ->each(function (Interview $interview) use ($service, $column, &$sent) {
                    $service->notify($interview, InterviewNotification::REMINDER);
                    $interview->forceFill([$column => now()])->save();
                    $sent++;
                });
        }

        $this->info("{$sent} rappel(s) envoyé(s).");

        return self::SUCCESS;
    }
}
