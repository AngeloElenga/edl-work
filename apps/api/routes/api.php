<?php

use App\Http\Controllers\Api\V1\Admin;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\Admin\FeatureFlagController;
use App\Http\Controllers\Api\V1\Admin\JobModerationController;
use App\Http\Controllers\Api\V1\Jobs\ApplicationController;
use App\Http\Controllers\Api\V1\Jobs\ApplicationReviewController;
use App\Http\Controllers\Api\V1\Jobs\JobController;
use App\Http\Controllers\Api\V1\Jobs\JobManageController;
use App\Http\Controllers\Api\V1\Jobs\ResumeController;
use App\Http\Controllers\Api\V1\Jobs\InterviewManageController;
use App\Http\Controllers\Api\V1\Jobs\MyInterviewController;
use App\Http\Controllers\Api\V1\Admin\OrganizationAdminController;
use App\Http\Controllers\Api\V1\Organizations\DocumentController;
use App\Http\Controllers\Api\V1\Organizations\InvitationController;
use App\Http\Controllers\Api\V1\Organizations\MemberController;
use App\Http\Controllers\Api\V1\Organizations\OrganizationController;
use App\Http\Controllers\Api\V1\Organizations\OrganizationLogoController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\OtpController;
use App\Http\Controllers\Api\V1\Auth\PasswordResetController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\Api\V1\Auth\SessionController;
use App\Http\Controllers\Api\V1\Auth\TwoFactorController;
use App\Http\Controllers\Api\V1\Auth\VerificationController;
use App\Http\Controllers\Api\V1\FeatureController;
use App\Http\Controllers\Api\V1\GeoController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\Me\AvatarController;
use App\Http\Controllers\Api\V1\Me\ConsentController;
use App\Http\Controllers\Api\V1\Me\ContactController;
use App\Http\Controllers\Api\V1\Me\EducationController;
use App\Http\Controllers\Api\V1\Me\ExperienceController;
use App\Http\Controllers\Api\V1\Me\NotificationController;
use App\Http\Controllers\Api\V1\Me\ProfileController;
use App\Http\Controllers\Api\V1\Me\SkillController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\PublicProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API EDL — version 1
|--------------------------------------------------------------------------
| Toutes les routes sont préfixées par /api/v1.
| Laravel est la seule autorité sur les permissions : chaque route privée
| passe par auth:sanctum + active, puis par une policy ou une permission.
*/

Route::prefix('v1')->name('v1.')->group(function () {

    // Public
    Route::get('health', HealthController::class)->name('health');
    Route::get('features', FeatureController::class)->name('features');

    Route::prefix('geo')->name('geo.')->group(function () {
        Route::get('communes', [GeoController::class, 'communes'])->name('communes');
        Route::get('communes/{commune}/quartiers', [GeoController::class, 'quartiers'])->name('quartiers');
    });

    // Authentification (module A)
    Route::prefix('auth')->name('auth.')->group(function () {
        Route::middleware('throttle:auth-send')->group(function () {
            Route::post('register', RegisterController::class)->middleware('feature:registration')->name('register');
            Route::post('otp/resend', [OtpController::class, 'resend'])->name('otp.resend');
            Route::post('login', [LoginController::class, 'password'])->name('login');
            Route::post('login/otp', [LoginController::class, 'requestOtp'])->middleware('feature:login_sms_code')->name('login.otp');
            Route::post('password/forgot', [PasswordResetController::class, 'forgot'])->name('password.forgot');
        });

        Route::middleware('throttle:auth-verify')->group(function () {
            Route::post('verify', VerificationController::class)->name('verify');
            Route::post('login/otp/verify', [LoginController::class, 'verifyOtp'])->middleware('feature:login_sms_code')->name('login.otp.verify');
            Route::post('password/reset', [PasswordResetController::class, 'reset'])->name('password.reset');
            Route::post('mfa/challenge', [TwoFactorController::class, 'challenge'])->name('mfa.challenge');
        });

        Route::middleware(['auth:sanctum', 'active'])->group(function () {
            Route::post('logout', [LoginController::class, 'logout'])->name('logout');
            Route::get('sessions', [SessionController::class, 'index'])->name('sessions.index');
            Route::delete('sessions', [SessionController::class, 'destroyOthers'])->name('sessions.destroy-others');
            Route::delete('sessions/{session}', [SessionController::class, 'destroy'])->whereNumber('session')->name('sessions.destroy');
            Route::get('login-history', [SessionController::class, 'history'])->name('login-history');
            Route::put('password', [\App\Http\Controllers\Api\V1\Auth\PasswordController::class, 'update'])->middleware('throttle:auth-verify')->name('password.update');

            Route::get('mfa', [TwoFactorController::class, 'show'])->name('mfa.show');
            Route::post('mfa/setup', [TwoFactorController::class, 'setup'])->name('mfa.setup');
            Route::middleware('throttle:auth-verify')->group(function () {
                Route::post('mfa/confirm', [TwoFactorController::class, 'confirm'])->name('mfa.confirm');
                Route::post('mfa/recovery-codes', [TwoFactorController::class, 'regenerateRecoveryCodes'])->name('mfa.recovery-codes');
                Route::delete('mfa', [TwoFactorController::class, 'destroy'])->name('mfa.destroy');
            });
        });
    });

    // Profils publics et référentiel des compétences
    Route::get('profiles/{edlId}', PublicProfileController::class)->middleware('feature:public_profiles')->name('profiles.show');
    Route::get('skills', [SkillController::class, 'search'])->name('skills.search');

    // EDL Jobs : recherche publique
    Route::middleware('feature:jobs')->group(function () {
        Route::get('jobs', [JobController::class, 'index'])->name('jobs.index');
        Route::get('jobs/{slug}', [JobController::class, 'show'])->where('slug', '[a-z0-9\-]+')->name('jobs.show');
        Route::get('job-categories', [JobController::class, 'categories'])->name('jobs.categories');
    });

    // Annuaire public des organisations
    Route::get('organizations', [OrganizationController::class, 'index'])->name('organizations.index');
    Route::get('organizations/{slug}', [OrganizationController::class, 'show'])->where('slug', '[a-z0-9\-]+')->name('organizations.show');

    // Authentifié : l'utilisateur et ses propres données
    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::get('me', MeController::class)->name('me');

        // Signalements par les utilisateurs (10 par 24 h, contrôlé dans le contrôleur).
        Route::post('reports', [ReportController::class, 'store'])->middleware('throttle:10,1')->name('reports.store');

        Route::prefix('me')->name('me.')->group(function () {
            Route::get('profile', [ProfileController::class, 'show'])->name('profile.show');
            Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
            Route::post('avatar', [AvatarController::class, 'store'])->middleware('feature:avatar_upload')->name('avatar.store');
            Route::delete('avatar', [AvatarController::class, 'destroy'])->name('avatar.destroy');

            Route::put('skills', [SkillController::class, 'sync'])->name('skills.sync');

            Route::get('experiences', [ExperienceController::class, 'index'])->name('experiences.index');
            Route::post('experiences', [ExperienceController::class, 'store'])->name('experiences.store');
            Route::put('experiences/{experience}', [ExperienceController::class, 'update'])->whereNumber('experience')->name('experiences.update');
            Route::delete('experiences/{experience}', [ExperienceController::class, 'destroy'])->whereNumber('experience')->name('experiences.destroy');

            Route::get('educations', [EducationController::class, 'index'])->name('educations.index');
            Route::post('educations', [EducationController::class, 'store'])->name('educations.store');
            Route::put('educations/{education}', [EducationController::class, 'update'])->whereNumber('education')->name('educations.update');
            Route::delete('educations/{education}', [EducationController::class, 'destroy'])->whereNumber('education')->name('educations.destroy');

            Route::put('profiles', [\App\Http\Controllers\Api\V1\Me\ProfileTypesController::class, 'update'])->name('profiles.update');
            Route::get('consents', [ConsentController::class, 'index'])->name('consents.index');
            Route::put('consents/{type}', [ConsentController::class, 'update'])->name('consents.update');

            Route::post('contacts/{type}/request', [ContactController::class, 'request'])
                ->whereIn('type', ['email', 'phone'])->middleware('throttle:auth-send')->name('contacts.request');
            Route::post('contacts/{type}/verify', [ContactController::class, 'verify'])
                ->whereIn('type', ['email', 'phone'])->middleware('throttle:auth-verify')->name('contacts.verify');

            Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
            Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread');
            Route::post('notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
            Route::post('notifications/{notification}/read', [NotificationController::class, 'markRead'])->whereUuid('notification')->name('notifications.read');
            Route::delete('notifications/{notification}', [NotificationController::class, 'destroy'])->whereUuid('notification')->name('notifications.destroy');
            Route::get('notification-preferences', [NotificationController::class, 'preferences'])->name('notification-preferences');
            Route::put('notification-preferences', [NotificationController::class, 'updatePreferences'])->name('notification-preferences.update');

            Route::get('organizations', [OrganizationController::class, 'mine'])->name('organizations');
            Route::get('invitations', [InvitationController::class, 'mine'])->name('invitations');
            Route::post('invitations/{invitation}/accept', [InvitationController::class, 'accept'])->whereNumber('invitation')->name('invitations.accept');
            Route::post('invitations/{invitation}/decline', [InvitationController::class, 'decline'])->whereNumber('invitation')->name('invitations.decline');
        });

        // EDL Jobs : candidat
        Route::middleware('feature:jobs')->group(function () {
            Route::post('jobs/{job}/apply', [ApplicationController::class, 'apply'])->whereUuid('job')->name('jobs.apply');
            Route::post('jobs/{job}/save', [ApplicationController::class, 'save'])->whereUuid('job')->name('jobs.save');
            Route::delete('jobs/{job}/save', [ApplicationController::class, 'unsave'])->whereUuid('job')->name('jobs.unsave');

            Route::get('me/applications', [ApplicationController::class, 'index'])->name('me.applications.index');
            Route::get('me/applications/{application:public_id}', [ApplicationController::class, 'show'])->name('me.applications.show');
            Route::post('me/applications/{application:public_id}/withdraw', [ApplicationController::class, 'withdraw'])->name('me.applications.withdraw');
            Route::get('me/saved-jobs', [ApplicationController::class, 'saved'])->name('me.saved-jobs');

            Route::get('me/resumes', [ResumeController::class, 'index'])->name('me.resumes.index');
            Route::post('me/resumes', [ResumeController::class, 'store'])->name('me.resumes.store');
            Route::post('me/resumes/{resume}/default', [ResumeController::class, 'makeDefault'])->whereNumber('resume')->name('me.resumes.default');
            Route::get('me/resumes/{resume}', [ResumeController::class, 'download'])->whereNumber('resume')->name('me.resumes.download');
            Route::delete('me/resumes/{resume}', [ResumeController::class, 'destroy'])->whereNumber('resume')->name('me.resumes.destroy');

            // EDL Jobs : équipe de recrutement
            Route::get('organizations/{organization:public_id}/jobs', [JobManageController::class, 'index'])->name('organizations.jobs.index');
            Route::post('organizations/{organization:public_id}/jobs', [JobManageController::class, 'store'])->name('organizations.jobs.store');
            Route::prefix('manage/jobs/{job:public_id}')->name('manage.jobs.')->group(function () {
                Route::get('/', [JobManageController::class, 'show'])->name('show');
                Route::put('/', [JobManageController::class, 'update'])->name('update');
                Route::delete('/', [JobManageController::class, 'destroy'])->name('destroy');
                Route::post('publish', [JobManageController::class, 'publish'])->name('publish');
                Route::post('close', [JobManageController::class, 'close'])->name('close');
                Route::get('applications', [ApplicationReviewController::class, 'index'])->name('applications');
                Route::get('board', [ApplicationReviewController::class, 'board'])->name('board');
            });
            Route::get('manage/applications/{application:public_id}', [ApplicationReviewController::class, 'show'])->name('manage.applications.show');
            Route::put('manage/applications/{application:public_id}/status', [ApplicationReviewController::class, 'updateStatus'])->name('manage.applications.status');
            Route::get('manage/applications/{application:public_id}/resume', [ApplicationReviewController::class, 'resume'])->name('manage.applications.resume');

            // Entretiens (cahier §B.4)
            Route::post('manage/applications/{application:public_id}/interviews', [InterviewManageController::class, 'store'])->name('manage.interviews.store');
            Route::get('organizations/{organization:public_id}/interviews', [InterviewManageController::class, 'index'])->name('organizations.interviews');
            Route::post('manage/interviews/check-in', [InterviewManageController::class, 'checkIn'])
                ->middleware(['feature:interview_qr_checkin', 'throttle:auth-verify'])->name('manage.interviews.check-in');
            Route::prefix('manage/interviews/{interview:public_id}')->name('manage.interviews.')->group(function () {
                Route::get('/', [InterviewManageController::class, 'show'])->name('show');
                Route::put('slots', [InterviewManageController::class, 'reschedule'])->name('reschedule');
                Route::post('cancel', [InterviewManageController::class, 'cancel'])->name('cancel');
                Route::post('report', [InterviewManageController::class, 'complete'])->name('report');
                Route::post('no-show', [InterviewManageController::class, 'noShow'])->name('no-show');
            });

            Route::get('me/interviews', [MyInterviewController::class, 'index'])->name('me.interviews.index');
            Route::prefix('me/interviews/{interview:public_id}')->name('me.interviews.')->group(function () {
                Route::get('/', [MyInterviewController::class, 'show'])->name('show');
                Route::post('confirm', [MyInterviewController::class, 'confirm'])->name('confirm');
                Route::post('other-slots', [MyInterviewController::class, 'requestOtherSlots'])->name('other-slots');
                Route::post('cancel', [MyInterviewController::class, 'cancel'])->name('cancel');
                Route::get('qr', [MyInterviewController::class, 'qr'])->middleware('feature:interview_qr_checkin')->name('qr');
            });
        });

        // Gestion d'une organisation par ses membres (identifiant public UUID)
        Route::post('organizations', [OrganizationController::class, 'store'])->name('organizations.store');
        Route::prefix('organizations/{organization:public_id}')->name('organizations.')->group(function () {
            Route::get('manage', [OrganizationController::class, 'internal'])->name('internal');
            Route::put('/', [OrganizationController::class, 'update'])->name('update');
            Route::delete('/', [OrganizationController::class, 'destroy'])->name('destroy');
            Route::post('logo', [OrganizationLogoController::class, 'store'])->name('logo.store');
            Route::delete('logo', [OrganizationLogoController::class, 'destroy'])->name('logo.destroy');

            Route::get('members', [MemberController::class, 'index'])->name('members.index');
            Route::put('members/{user}', [MemberController::class, 'update'])->whereUuid('user')->name('members.update');
            Route::delete('members/{user}', [MemberController::class, 'destroy'])->whereUuid('user')->name('members.destroy');
            Route::delete('membership', [MemberController::class, 'leave'])->name('leave');
            Route::post('transfer-ownership', [MemberController::class, 'transferOwnership'])->name('transfer');

            Route::get('invitations', [InvitationController::class, 'index'])->name('invitations.index');
            Route::post('invitations', [InvitationController::class, 'store'])->middleware('throttle:auth-send')->name('invitations.store');
            Route::delete('invitations/{invitation}', [InvitationController::class, 'destroy'])->whereNumber('invitation')->name('invitations.destroy');

            Route::get('documents', [DocumentController::class, 'index'])->name('documents.index');
            Route::post('documents', [DocumentController::class, 'store'])->name('documents.store');
            Route::get('documents/{document}', [DocumentController::class, 'download'])->whereNumber('document')->name('documents.download');
            Route::delete('documents/{document}', [DocumentController::class, 'destroy'])->whereNumber('document')->name('documents.destroy');
            Route::post('verification', [DocumentController::class, 'requestVerification'])->name('verification.request');
        });
    });

    // Administration : équipe EDL avec double authentification activée.
    Route::prefix('admin')->name('admin.')->middleware(['auth:sanctum', 'active', 'staff'])->group(function () {
        Route::get('overview', Admin\DashboardController::class)->name('overview');

        Route::prefix('users')->name('users.')->group(function () {
            Route::middleware('can:users.view')->group(function () {
                Route::get('/', [Admin\UserAdminController::class, 'index'])->name('index');
                Route::get('{user:public_id}', [Admin\UserAdminController::class, 'show'])->whereUuid('user')->name('show');
            });
            Route::middleware('can:users.manage')->group(function () {
                Route::post('{user:public_id}/suspend', [Admin\UserAdminController::class, 'suspend'])->whereUuid('user')->name('suspend');
                Route::post('{user:public_id}/reactivate', [Admin\UserAdminController::class, 'reactivate'])->whereUuid('user')->name('reactivate');
            });
            Route::put('{user:public_id}/staff-roles', [Admin\UserAdminController::class, 'updateStaffRoles'])
                ->whereUuid('user')->middleware('can:roles.manage')->name('staff-roles');
        });

        Route::middleware('can:reports.handle')->prefix('reports')->name('reports.')->group(function () {
            Route::get('/', [Admin\ReportAdminController::class, 'index'])->name('index');
            Route::post('{report}/handle', [Admin\ReportAdminController::class, 'handle'])->whereNumber('report')->name('handle');
        });

        Route::get('audit-logs', [Admin\AuditLogController::class, 'index'])->middleware('can:audit.view')->name('audit-logs');

        Route::middleware('can:organizations.verify')->prefix('organizations')->name('organizations.')->group(function () {
            Route::get('verifications', [OrganizationAdminController::class, 'verificationQueue'])->name('verifications');
            Route::get('{organization:public_id}', [OrganizationAdminController::class, 'show'])->whereUuid('organization')->name('show');
            Route::post('{organization:public_id}/verification/approve', [OrganizationAdminController::class, 'approve'])->whereUuid('organization')->name('approve');
            Route::post('{organization:public_id}/verification/reject', [OrganizationAdminController::class, 'reject'])->whereUuid('organization')->name('reject');
        });

        Route::middleware('can:jobs.moderate')->prefix('jobs/{job:public_id}')->name('jobs.')->group(function () {
            Route::post('suspend', [JobModerationController::class, 'suspend'])->name('suspend');
            Route::post('restore', [JobModerationController::class, 'restore'])->name('restore');
        });

        Route::middleware('can:organizations.manage')->prefix('organizations/{organization:public_id}')->name('organizations.')->group(function () {
            Route::post('suspend', [OrganizationAdminController::class, 'suspend'])->name('suspend');
            Route::post('reactivate', [OrganizationAdminController::class, 'reactivate'])->name('reactivate');
        });

        Route::middleware('can:features.manage')->prefix('features')->name('features.')->group(function () {
            Route::get('/', [FeatureFlagController::class, 'index'])->name('index');
            Route::put('{feature}', [FeatureFlagController::class, 'update'])->name('update');
            Route::get('{feature}/pilot', [FeatureFlagController::class, 'targets'])->name('pilot.index');
            Route::post('{feature}/pilot', [FeatureFlagController::class, 'addTarget'])->name('pilot.store');
            Route::delete('{feature}/pilot/{edlId}', [FeatureFlagController::class, 'removeTarget'])->name('pilot.destroy');
        });
    });
});
