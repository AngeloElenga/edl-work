<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\ApplicationStatus;
use App\Enums\InterviewStatus;
use App\Enums\JobStatus;
use App\Enums\ReportStatus;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Application;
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
            'moderation' => [
                'open_reports' => Report::where('status', ReportStatus::Open->value)->count(),
            ],
            'generated_at' => now()->toIso8601String(),
        ]);
    }
}
