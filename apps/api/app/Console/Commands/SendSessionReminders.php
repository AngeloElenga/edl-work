<?php

namespace App\Console\Commands;

use App\Enums\EnrollmentStatus;
use App\Enums\SessionStatus;
use App\Models\CourseSession;
use App\Models\Enrollment;
use App\Notifications\TrainingNotification;
use Illuminate\Console\Command;

/** Rappel aux apprenants inscrits, dans les 24 heures qui précèdent une séance. */
class SendSessionReminders extends Command
{
    protected $signature = 'trainings:remind';

    protected $description = 'Envoie les rappels de séance de formation (24 h avant)';

    public function handle(): int
    {
        $sent = 0;

        CourseSession::query()
            ->where('status', SessionStatus::Scheduled->value)
            ->whereNull('reminder_sent_at')
            ->whereBetween('starts_at', [now(), now()->addHours(24)])
            ->whereHas('course', fn ($q) => $q->whereIn('status', ['published', 'archived']))
            ->with('course.organization')
            ->get()
            ->each(function (CourseSession $session) use (&$sent) {
                // Marqué avant l'envoi : une erreur ne provoque jamais de doublon.
                $session->forceFill(['reminder_sent_at' => now()])->save();

                Enrollment::where('course_id', $session->course_id)
                    ->where('status', EnrollmentStatus::Active->value)
                    ->with('user')
                    ->get()
                    ->each(function (Enrollment $enrollment) use ($session, &$sent) {
                        $enrollment->setRelation('course', $session->course);
                        $enrollment->user->notify(new TrainingNotification($enrollment, TrainingNotification::SESSION_REMINDER, $session));
                        $sent++;
                    });
            });

        $this->info("{$sent} rappel(s) envoyé(s).");

        return self::SUCCESS;
    }
}
