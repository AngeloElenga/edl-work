<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\ApplicationStatus;
use App\Enums\CourseStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\InterviewStatus;
use App\Enums\JobStatus;
use App\Enums\ReportStatus;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Application;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Interview;
use App\Models\JobOffer;
use App\Models\Organization;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\JsonResponse;

/** Tableau de bord de l'équipe EDL (cahier §L.1, §9 : indicateurs du MVP Emploi). */
class DashboardController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $weekAgo = now()->subWeek();
        $monthAgo = now()->subDays(30);

        $applications = Application::query();
        $hired = Application::where('status', ApplicationStatus::Hired->value)->count();
        $totalApplications = (clone $applications)->count();

        return ApiResponse::success([
            'users' => [
                'total' => User::count(),
                'new_this_week' => User::where('created_at', '>=', $weekAgo)->count(),
                'active_30_days' => User::where('last_login_at', '>=', $monthAgo)->count(),
                'suspended' => User::where('status', UserStatus::Suspended->value)->count(),
                'verified_contact' => User::where(fn ($q) => $q->whereNotNull('email_verified_at')->orWhereNotNull('phone_verified_at'))->count(),
            ],
            'organizations' => [
                'total' => Organization::count(),
                'verified' => Organization::where('verification_status', VerificationStatus::Verified->value)->count(),
                'pending_verification' => Organization::where('verification_status', VerificationStatus::Pending->value)->count(),
            ],
            'jobs' => [
                'published' => JobOffer::open()->count(),
                'published_this_week' => JobOffer::where('published_at', '>=', $weekAgo)->count(),
                'suspended' => JobOffer::where('status', JobStatus::Suspended->value)->count(),
            ],
            'applications' => [
                'total' => $totalApplications,
                'this_week' => Application::where('created_at', '>=', $weekAgo)->count(),
                'hired' => $hired,
                // Taux de candidatures abouties (cahier §9).
                'success_rate' => $totalApplications > 0 ? round($hired / $totalApplications * 100, 1) : 0.0,
            ],
            'interviews' => [
                'upcoming' => Interview::where('status', InterviewStatus::Confirmed->value)->where('scheduled_at', '>=', now())->count(),
                'completed' => Interview::where('status', InterviewStatus::Completed->value)->count(),
                'no_show' => Interview::where('status', InterviewStatus::NoShow->value)->count(),
            ],
            // Formations (cahier §9 : indicateurs de formation).
            'trainings' => [
                'published' => Course::listed()->count(),
                'suspended' => Course::where('status', CourseStatus::Suspended->value)->count(),
                'enrollments' => Enrollment::where('status', '!=', EnrollmentStatus::Cancelled->value)->count(),
                'enrollments_this_week' => Enrollment::where('enrolled_at', '>=', $weekAgo)->count(),
                'completed' => Enrollment::where('status', EnrollmentStatus::Completed->value)->count(),
                'certificates' => Certificate::whereNull('revoked_at')->count(),
            ],
            // Services (cahier §9 : indicateurs de sous-traitance).
            'services' => [
                'open_missions' => \App\Models\Mission::listed()->count(),
                'missions_this_week' => \App\Models\Mission::where('published_at', '>=', $weekAgo)->count(),
                'quotes_this_week' => \App\Models\Quote::where('created_at', '>=', $weekAgo)->count(),
                'active_contracts' => \App\Models\Contract::whereIn('status', ['active', 'disputed'])->count(),
                'completed_contracts' => \App\Models\Contract::where('status', 'completed')->count(),
                'providers' => \App\Models\ProviderProfile::listed()->count(),
                'open_disputes' => \App\Models\Dispute::whereIn('status', ['open', 'mediation'])->count(),
                // Taux de litige : contrats ayant connu un litige parmi ceux qui ont démarré.
                'dispute_rate' => ($started = \App\Models\Contract::whereNotNull('started_at')->count()) > 0
                    ? round(\App\Models\Contract::whereNotNull('started_at')->has('disputes')->count() / $started * 100, 1) : 0.0,
                'contracted_by_currency' => \App\Models\Contract::whereIn('status', ['active', 'disputed', 'completed'])
                    ->selectRaw('currency, sum(amount) as total')->groupBy('currency')->pluck('total', 'currency')->map(fn ($v) => (int) $v),
            ],
            'moderation' => [
                'open_reports' => Report::where('status', ReportStatus::Open->value)->count(),
                'missions_to_review' => \App\Models\Mission::where('status', 'open')->whereIn('review_risk', ['medium', 'high'])->count(),
            ],
            'generated_at' => now()->toIso8601String(),
        ]);
    }
}
