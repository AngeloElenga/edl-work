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
use App\Http\Controllers\Api\V1\Trainings;
use App\Http\Controllers\Api\V1\Marketplace;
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
        Route::get('provinces', [GeoController::class, 'provinces'])->name('provinces');
        Route::get('cities', [GeoController::class, 'cities'])->name('cities');
        Route::get('communes', [GeoController::class, 'communes'])->name('communes');
        Route::get('communes/{commune}/quartiers', [GeoController::class, 'quartiers'])->whereNumber('commune')->name('quartiers');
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

    // Formations : catalogue public (cahier §D)
    Route::middleware('feature:trainings')->group(function () {
        Route::get('courses', [Trainings\CourseController::class, 'index'])->name('courses.index');
        Route::get('course-categories', [Trainings\CourseController::class, 'categories'])->name('courses.categories');
        Route::get('courses/{slug}', [Trainings\CourseController::class, 'show'])->where('slug', '[a-z0-9\-]+')->name('courses.show');
        Route::get('courses/{slug}/reviews', [Trainings\CourseController::class, 'reviews'])->where('slug', '[a-z0-9\-]+')->name('courses.reviews');
        Route::get('courses/{slug}/lessons/{lesson}/preview', [Trainings\CourseController::class, 'preview'])->where('slug', '[a-z0-9\-]+')->whereUuid('lesson')->name('courses.preview');
        Route::get('courses/{slug}/lessons/{lesson}/file', [Trainings\CourseController::class, 'previewFile'])->where('slug', '[a-z0-9\-]+')->whereUuid('lesson')->name('courses.preview-file');
    });

    // Vérification publique d'une attestation (toujours possible, même si les formations sont fermées).
    // Services (cahier §C) : partie publique
    Route::middleware('feature:services')->group(function () {
        Route::get('service-categories', [Marketplace\CatalogController::class, 'categories'])->name('service-categories.index');
        Route::get('missions', [Marketplace\CatalogController::class, 'missions'])->name('missions.index');
        Route::get('missions/{mission}', [Marketplace\CatalogController::class, 'mission'])->where('mission', '[a-z0-9\-]+')->name('missions.show');
        Route::get('providers', [Marketplace\CatalogController::class, 'providers'])->name('providers.index');
        Route::get('providers/{edlId}', [Marketplace\CatalogController::class, 'provider'])->where('edlId', '[A-Za-z0-9\-]{8,20}')->name('providers.show');
        Route::get('providers/{edlId}/reviews', [Marketplace\CatalogController::class, 'providerReviews'])->where('edlId', '[A-Za-z0-9\-]{8,20}')->name('providers.reviews');
    });

    Route::get('certificates/{code}', [Trainings\CertificateController::class, 'verify'])->where('code', '[A-Za-z0-9\-]{8,20}')->middleware('throttle:60,1')->name('certificates.verify');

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
            // Assistants IA : chacun derrière son interrupteur ; 10 demandes par minute au plus.
            Route::get('ai/status', [\App\Http\Controllers\Api\V1\AI\AssistantController::class, 'status'])->name('ai.status');
            Route::middleware('throttle:10,1')->group(function () {
                Route::post('organizations/{organization:public_id}/ai/job-draft', [\App\Http\Controllers\Api\V1\AI\AssistantController::class, 'jobDraft'])->middleware('feature:ai_job_writing')->name('ai.job-draft');
                Route::post('me/resumes/{resume}/read', [\App\Http\Controllers\Api\V1\AI\AssistantController::class, 'readResume'])->whereNumber('resume')->middleware('feature:ai_cv_parsing')->name('ai.read-resume');
                Route::post('manage/applications/{application:public_id}/ai-summary', [\App\Http\Controllers\Api\V1\AI\AssistantController::class, 'applicationSummary'])->middleware('feature:ai_application_summary')->name('ai.application-summary');
            });
            Route::get('me/job-suggestions', [\App\Http\Controllers\Api\V1\Jobs\SuggestionController::class, 'jobs'])->middleware('feature:ai_matching')->name('me.job-suggestions');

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
                Route::get('suggested-candidates', [\App\Http\Controllers\Api\V1\Jobs\SuggestionController::class, 'candidates'])->middleware('feature:ai_matching')->name('suggested-candidates');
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

        // Formations (cahier §D) : apprenant
        Route::middleware('feature:trainings')->group(function () {
            Route::post('courses/{course}/enroll', [Trainings\LearningController::class, 'enroll'])->whereUuid('course')->middleware('throttle:20,1')->name('courses.enroll');
            Route::post('courses/{course}/save', [Trainings\CourseController::class, 'save'])->whereUuid('course')->name('courses.save');
            Route::delete('courses/{course}/save', [Trainings\CourseController::class, 'unsave'])->whereUuid('course')->name('courses.unsave');
            Route::get('me/saved-courses', [Trainings\CourseController::class, 'saved'])->name('me.saved-courses');
            Route::get('me/course-suggestions', [Trainings\SuggestionController::class, 'index'])->name('me.course-suggestions');
            Route::get('me/certificates', [Trainings\LearningController::class, 'certificates'])->name('me.certificates');
            Route::get('me/teaching', [Trainings\CourseManageController::class, 'teaching'])->name('me.teaching');
            Route::get('me/enrollments', [Trainings\LearningController::class, 'index'])->name('me.enrollments.index');
            Route::prefix('me/enrollments/{enrollment}')->name('me.enrollments.')->group(function () {
                Route::get('/', [Trainings\LearningController::class, 'show'])->name('show');
                Route::post('cancel', [Trainings\LearningController::class, 'cancel'])->name('cancel');
                Route::put('review', [Trainings\LearningController::class, 'review'])->name('review');
                Route::get('lessons/{lesson}', [Trainings\LearningController::class, 'lesson'])->whereUuid('lesson')->name('lesson');
                Route::get('lessons/{lesson}/file', [Trainings\LearningController::class, 'lessonFile'])->whereUuid('lesson')->name('lesson.file');
                Route::post('lessons/{lesson}/complete', [Trainings\LearningController::class, 'complete'])->whereUuid('lesson')->name('lesson.complete');
                Route::post('lessons/{lesson}/attempts', [Trainings\LearningController::class, 'attempt'])->whereUuid('lesson')->middleware('throttle:30,1')->name('lesson.attempt');
                Route::get('sessions/{session}/qr', [Trainings\LearningController::class, 'qr'])->whereUuid('session')->middleware('feature:training_qr_attendance')->name('session.qr');
            });

            // Formations : équipe de l'organisme
            Route::get('organizations/{organization:public_id}/courses', [Trainings\CourseManageController::class, 'index'])->name('organizations.courses.index');
            Route::post('organizations/{organization:public_id}/courses', [Trainings\CourseManageController::class, 'store'])->name('organizations.courses.store');
            Route::get('organizations/{organization:public_id}/training-stats', [Trainings\CourseManageController::class, 'organizationStats'])->name('organizations.training-stats');

            Route::prefix('manage/courses/{course:public_id}')->name('manage.courses.')->group(function () {
                Route::get('/', [Trainings\CourseManageController::class, 'show'])->name('show');
                Route::put('/', [Trainings\CourseManageController::class, 'update'])->name('update');
                Route::delete('/', [Trainings\CourseManageController::class, 'destroy'])->name('destroy');
                Route::post('publish', [Trainings\CourseManageController::class, 'publish'])->name('publish');
                Route::post('archive', [Trainings\CourseManageController::class, 'archive'])->name('archive');
                Route::post('cancel', [Trainings\CourseManageController::class, 'cancel'])->name('cancel');
                Route::post('finalize', [Trainings\CourseManageController::class, 'finalize'])->name('finalize');
                Route::post('cover', [Trainings\CourseManageController::class, 'cover'])->name('cover');
                Route::delete('cover', [Trainings\CourseManageController::class, 'removeCover'])->name('cover.destroy');
                Route::put('instructors', [Trainings\CourseManageController::class, 'instructors'])->name('instructors');
                Route::get('stats', [Trainings\CourseManageController::class, 'stats'])->name('stats');

                Route::get('content', [Trainings\ContentController::class, 'outline'])->name('content');
                Route::post('sections', [Trainings\ContentController::class, 'storeSection'])->name('sections.store');
                Route::post('lessons', [Trainings\ContentController::class, 'storeLesson'])->name('lessons.store');
                Route::put('order', [Trainings\ContentController::class, 'reorder'])->name('order');

                Route::get('sessions', [Trainings\SessionManageController::class, 'index'])->name('sessions.index');
                Route::post('sessions', [Trainings\SessionManageController::class, 'store'])->name('sessions.store');

                Route::get('learners', [Trainings\LearnerManageController::class, 'index'])->name('learners');
                Route::post('assignments', [Trainings\LearnerManageController::class, 'assign'])->name('assignments');
            });

            Route::put('manage/sections/{section}', [Trainings\ContentController::class, 'updateSection'])->whereNumber('section')->name('manage.sections.update');
            Route::delete('manage/sections/{section}', [Trainings\ContentController::class, 'destroySection'])->whereNumber('section')->name('manage.sections.destroy');

            Route::prefix('manage/lessons/{lesson:public_id}')->name('manage.lessons.')->group(function () {
                Route::put('/', [Trainings\ContentController::class, 'updateLesson'])->name('update');
                Route::delete('/', [Trainings\ContentController::class, 'destroyLesson'])->name('destroy');
                Route::get('file', [Trainings\ContentController::class, 'downloadFile'])->name('file');
                Route::post('file', [Trainings\ContentController::class, 'uploadFile'])->name('file.store');
                Route::delete('file', [Trainings\ContentController::class, 'removeFile'])->name('file.destroy');
                Route::put('questions', [Trainings\ContentController::class, 'questions'])->name('questions');
                Route::post('ai-quiz', [Trainings\ContentController::class, 'aiQuiz'])->middleware(['feature:ai_course_assistant', 'throttle:10,1'])->name('ai-quiz');
            });

            Route::post('manage/sessions/check-in', [Trainings\SessionManageController::class, 'checkIn'])
                ->middleware(['feature:training_qr_attendance', 'throttle:auth-verify'])->name('manage.sessions.check-in');
            Route::prefix('manage/sessions/{session:public_id}')->name('manage.sessions.')->group(function () {
                Route::put('/', [Trainings\SessionManageController::class, 'update'])->name('update');
                Route::post('cancel', [Trainings\SessionManageController::class, 'cancel'])->name('cancel');
                Route::get('attendance', [Trainings\SessionManageController::class, 'roster'])->name('roster');
                Route::post('attendance', [Trainings\SessionManageController::class, 'mark'])->name('mark');
            });

            Route::prefix('manage/enrollments/{enrollment:public_id}')->name('manage.enrollments.')->group(function () {
                Route::get('/', [Trainings\LearnerManageController::class, 'show'])->name('show');
                Route::post('confirm-payment', [Trainings\LearnerManageController::class, 'confirmPayment'])->name('confirm-payment');
                Route::post('waive', [Trainings\LearnerManageController::class, 'waive'])->name('waive');
                Route::post('refunded', [Trainings\LearnerManageController::class, 'refunded'])->name('refunded');
                Route::post('cancel', [Trainings\LearnerManageController::class, 'cancel'])->name('cancel');
                Route::post('certificate', [Trainings\LearnerManageController::class, 'issueCertificate'])->name('certificate');
            });
            Route::post('manage/certificates/{code}/revoke', [Trainings\LearnerManageController::class, 'revokeCertificate'])->where('code', '[A-Za-z0-9\-]{8,20}')->name('manage.certificates.revoke');
        });

        // Services (cahier §C) : prestataires, clients, contrats, litiges
        Route::middleware('feature:services')->group(function () {
            Route::get('me/provider-profile', [Marketplace\ProviderProfileController::class, 'show'])->name('me.provider-profile.show');
            Route::put('me/provider-profile', [Marketplace\ProviderProfileController::class, 'update'])->name('me.provider-profile.update');
            Route::post('me/provider-profile/portfolio', [Marketplace\ProviderProfileController::class, 'storePortfolio'])->name('me.portfolio.store');
            Route::post('me/provider-profile/portfolio/{item}', [Marketplace\ProviderProfileController::class, 'updatePortfolio'])->whereNumber('item')->name('me.portfolio.update');
            Route::delete('me/provider-profile/portfolio/{item}', [Marketplace\ProviderProfileController::class, 'destroyPortfolio'])->whereNumber('item')->name('me.portfolio.destroy');
            Route::get('me/mission-suggestions', [Marketplace\ProviderProfileController::class, 'suggestions'])->middleware('feature:service_matching')->name('me.mission-suggestions');
            Route::get('me/mission-invitations', [Marketplace\ProviderProfileController::class, 'invitations'])->name('me.mission-invitations');

            Route::get('missions/{mission}/attachments/{attachment}', [Marketplace\CatalogController::class, 'attachment'])->whereUuid('mission')->whereNumber('attachment')->name('missions.attachments.download');
            Route::post('missions/{mission}/quotes', [Marketplace\QuoteController::class, 'store'])->whereUuid('mission')->middleware('throttle:20,1')->name('missions.quotes.store');
            Route::post('missions/{mission}/ai-quote', [Marketplace\QuoteController::class, 'aiDraft'])->whereUuid('mission')->middleware(['feature:ai_quote_assistant', 'throttle:10,1'])->name('missions.ai-quote');
            Route::get('me/quotes', [Marketplace\QuoteController::class, 'mine'])->name('me.quotes.index');
            Route::prefix('quotes/{quote:public_id}')->name('quotes.')->group(function () {
                Route::get('/', [Marketplace\QuoteController::class, 'show'])->name('show');
                Route::put('/', [Marketplace\QuoteController::class, 'update'])->name('update');
                Route::post('withdraw', [Marketplace\QuoteController::class, 'withdraw'])->name('withdraw');
                Route::post('shortlist', [Marketplace\QuoteController::class, 'shortlist'])->name('shortlist');
                Route::post('reject', [Marketplace\QuoteController::class, 'reject'])->name('reject');
                Route::post('accept', [Marketplace\QuoteController::class, 'accept'])->name('accept');
            });

            Route::get('me/missions', [Marketplace\MissionManageController::class, 'index'])->name('me.missions.index');
            Route::post('me/missions', [Marketplace\MissionManageController::class, 'store'])->middleware('throttle:20,1')->name('me.missions.store');
            Route::post('me/missions/ai-draft', [Marketplace\MissionManageController::class, 'aiDraft'])->middleware(['feature:ai_mission_writing', 'throttle:10,1'])->name('me.missions.ai-draft');
            Route::prefix('manage/missions/{mission:public_id}')->name('manage.missions.')->group(function () {
                Route::get('/', [Marketplace\MissionManageController::class, 'show'])->name('show');
                Route::put('/', [Marketplace\MissionManageController::class, 'update'])->name('update');
                Route::delete('/', [Marketplace\MissionManageController::class, 'destroy'])->name('destroy');
                Route::post('publish', [Marketplace\MissionManageController::class, 'publish'])->name('publish');
                Route::post('close', [Marketplace\MissionManageController::class, 'close'])->name('close');
                Route::post('cancel', [Marketplace\MissionManageController::class, 'cancel'])->name('cancel');
                Route::post('attachments', [Marketplace\MissionManageController::class, 'attach'])->name('attachments.store');
                Route::delete('attachments/{attachment}', [Marketplace\MissionManageController::class, 'detach'])->whereNumber('attachment')->name('attachments.destroy');
                Route::post('invitations', [Marketplace\MissionManageController::class, 'invite'])->middleware('throttle:30,1')->name('invite');
                Route::get('quotes', [Marketplace\MissionManageController::class, 'quotes'])->name('quotes');
                Route::get('suggested-providers', [Marketplace\MissionManageController::class, 'suggestedProviders'])->middleware('feature:service_matching')->name('suggested-providers');
            });

            Route::get('me/contracts', [Marketplace\ContractController::class, 'index'])->name('me.contracts.index');
            Route::post('contracts/check-in', [Marketplace\ContractController::class, 'checkIn'])->middleware(['feature:mission_qr_checkin', 'throttle:auth-verify'])->name('contracts.check-in');
            Route::prefix('contracts/{contract:public_id}')->name('contracts.')->group(function () {
                Route::get('/', [Marketplace\ContractController::class, 'show'])->name('show');
                Route::post('sign', [Marketplace\ContractController::class, 'sign'])->name('sign');
                Route::post('release', [Marketplace\ContractController::class, 'release'])->name('release');
                Route::post('cancel', [Marketplace\ContractController::class, 'cancel'])->name('cancel');
                Route::get('messages', [Marketplace\ContractController::class, 'messages'])->name('messages');
                Route::post('messages', [Marketplace\ContractController::class, 'postMessage'])->middleware('throttle:60,1')->name('messages.store');
                Route::get('messages/{message}/file', [Marketplace\ContractController::class, 'messageFile'])->whereNumber('message')->name('messages.file');
                Route::get('qr', [Marketplace\ContractController::class, 'qr'])->middleware('feature:mission_qr_checkin')->name('qr');
                Route::post('review', [Marketplace\ContractController::class, 'review'])->name('review');
                Route::get('dispute', [Marketplace\DisputeController::class, 'show'])->name('dispute');
                Route::post('disputes', [Marketplace\DisputeController::class, 'store'])->middleware('throttle:10,1')->name('disputes.store');
            });
            Route::prefix('milestones/{milestone:public_id}')->name('milestones.')->group(function () {
                Route::post('start', [Marketplace\ContractController::class, 'start'])->name('start');
                Route::post('deliver', [Marketplace\ContractController::class, 'deliver'])->middleware('throttle:20,1')->name('deliver');
                Route::post('approve', [Marketplace\ContractController::class, 'approve'])->name('approve');
                Route::post('revision', [Marketplace\ContractController::class, 'requestRevision'])->name('revision');
                Route::post('payment-declared', [Marketplace\ContractController::class, 'declarePayment'])->name('payment-declared');
                Route::post('payment-confirmed', [Marketplace\ContractController::class, 'confirmPayment'])->name('payment-confirmed');
            });
            Route::get('deliverable-files/{file}', [Marketplace\ContractController::class, 'deliverableFile'])->whereNumber('file')->name('deliverable-files.download');
            Route::prefix('disputes/{dispute:public_id}')->name('disputes.')->group(function () {
                Route::post('messages', [Marketplace\DisputeController::class, 'message'])->middleware('throttle:30,1')->name('messages');
                Route::post('withdraw', [Marketplace\DisputeController::class, 'withdraw'])->name('withdraw');
                Route::get('messages/{message}/file', [Marketplace\DisputeController::class, 'file'])->whereNumber('message')->name('file');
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

        Route::middleware('can:geo.manage')->prefix('geo')->name('geo.')->group(function () {
            Route::post('cities', [Admin\GeoAdminController::class, 'storeCity'])->name('cities.store');
            Route::put('cities/{city}', [Admin\GeoAdminController::class, 'updateCity'])->whereNumber('city')->name('cities.update');
            Route::post('cities/{city}/communes', [Admin\GeoAdminController::class, 'storeCommune'])->whereNumber('city')->name('communes.store');
            Route::put('communes/{commune}', [Admin\GeoAdminController::class, 'updateCommune'])->whereNumber('commune')->name('communes.update');
            Route::post('communes/{commune}/quartiers', [Admin\GeoAdminController::class, 'storeQuartiers'])->whereNumber('commune')->name('quartiers.store');
            Route::put('quartiers/{quartier}', [Admin\GeoAdminController::class, 'updateQuartier'])->whereNumber('quartier')->name('quartiers.update');
        });

        Route::get('audit-logs', [Admin\AuditLogController::class, 'index'])->middleware('can:audit.view')->name('audit-logs');

        Route::middleware('can:organizations.verify')->prefix('organizations')->name('organizations.')->group(function () {
            Route::get('verifications', [OrganizationAdminController::class, 'verificationQueue'])->name('verifications');
            Route::get('{organization:public_id}', [OrganizationAdminController::class, 'show'])->whereUuid('organization')->name('show');
            Route::post('{organization:public_id}/verification/approve', [OrganizationAdminController::class, 'approve'])->whereUuid('organization')->name('approve');
            Route::post('{organization:public_id}/verification/reject', [OrganizationAdminController::class, 'reject'])->whereUuid('organization')->name('reject');
        });

        Route::get('jobs/review', [JobModerationController::class, 'reviewQueue'])->middleware('can:jobs.moderate')->name('jobs.review');

        Route::middleware('can:jobs.moderate')->prefix('jobs/{job:public_id}')->name('jobs.')->group(function () {
            Route::post('review/clear', [JobModerationController::class, 'clearReview'])->name('review.clear');
            Route::post('suspend', [JobModerationController::class, 'suspend'])->name('suspend');
            Route::post('restore', [JobModerationController::class, 'restore'])->name('restore');
        });

        Route::middleware('can:content.moderate')->group(function () {
            Route::get('courses', [Admin\CourseAdminController::class, 'index'])->name('courses.index');
            Route::post('courses/{course:public_id}/suspend', [Admin\CourseAdminController::class, 'suspend'])->name('courses.suspend');
            Route::post('courses/{course:public_id}/restore', [Admin\CourseAdminController::class, 'restore'])->name('courses.restore');
            Route::post('course-reviews/{review}/visibility', [Admin\CourseAdminController::class, 'hideReview'])->whereNumber('review')->name('course-reviews.visibility');
        });

        // Services : modération des missions et des avis, catégories
        Route::middleware('can:content.moderate')->group(function () {
            Route::get('missions', [Admin\MarketplaceAdminController::class, 'missions'])->name('missions.index');
            Route::post('missions/{mission:public_id}/suspend', [Admin\MarketplaceAdminController::class, 'suspend'])->name('missions.suspend');
            Route::post('missions/{mission:public_id}/restore', [Admin\MarketplaceAdminController::class, 'restore'])->name('missions.restore');
            Route::post('service-reviews/{review}/visibility', [Admin\MarketplaceAdminController::class, 'hideReview'])->whereNumber('review')->name('service-reviews.visibility');
            Route::get('service-categories', [Admin\MarketplaceAdminController::class, 'categories'])->name('service-categories.index');
            Route::post('service-categories', [Admin\MarketplaceAdminController::class, 'storeCategory'])->name('service-categories.store');
            Route::put('service-categories/{category}', [Admin\MarketplaceAdminController::class, 'updateCategory'])->whereNumber('category')->name('service-categories.update');
        });

        // Services : médiation des litiges
        Route::middleware('can:disputes.handle')->prefix('disputes')->name('disputes.')->group(function () {
            Route::get('/', [Admin\MarketplaceAdminController::class, 'disputes'])->name('index');
            Route::get('{dispute:public_id}', [Admin\MarketplaceAdminController::class, 'dispute'])->name('show');
            Route::post('{dispute:public_id}/take', [Admin\MarketplaceAdminController::class, 'take'])->name('take');
            Route::post('{dispute:public_id}/messages', [Admin\MarketplaceAdminController::class, 'message'])->name('messages');
            Route::post('{dispute:public_id}/resolve', [Admin\MarketplaceAdminController::class, 'resolve'])->name('resolve');
            Route::get('deliverable-files/{file}', [Admin\MarketplaceAdminController::class, 'deliverableFile'])->whereNumber('file')->name('deliverable-files');
            Route::get('{dispute:public_id}/contract-messages/{message}/file', [Admin\MarketplaceAdminController::class, 'contractMessageFile'])->whereNumber('message')->name('contract-message-file');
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
