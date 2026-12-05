<?php

namespace App\Http\Controllers\Api\V1\Jobs;

use App\Enums\JobStatus;
use App\Enums\OrganizationRole;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Services\Moderation\JobReviewService;
use App\Http\Requests\JobOfferRequest;
use App\Http\Resources\JobOfferManageResource;
use App\Http\Responses\ApiResponse;
use App\Models\JobOffer;
use App\Models\Organization;
use App\Models\Skill;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Gestion des offres par l'équipe de recrutement d'une organisation.
 * Cycle : brouillon → publiée → clôturée (réouverture possible).
 */
class JobManageController extends Controller
{
    private const RELATIONS = ['organization', 'category', 'city', 'commune', 'quartier', 'skills'];

    public function index(Request $request, Organization $organization): JsonResponse
    {
        abort_unless($organization->hasRole($request->user(), OrganizationRole::Recruiter), 403);
        $request->validate(['status' => ['nullable', Rule::enum(JobStatus::class)]]);

        $jobs = $organization->jobOffers()
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->with(self::RELATIONS)
            ->withCount('applications')
            ->latest('id')
            ->paginate(20);

        return JobOfferManageResource::collection($jobs)->response();
    }

    public function store(JobOfferRequest $request, Organization $organization): JsonResponse
    {
        $this->authorize('create', [JobOffer::class, $organization]);

        $job = DB::transaction(function () use ($request, $organization) {
            $job = new JobOffer(Arr::except($request->validated(), ['skills']));
            $job->forceFill(['organization_id' => $organization->id, 'created_by' => $request->user()->id])->save();
            $this->syncSkills($job, $request->validated('skills'));

            return $job;
        });

        return ApiResponse::created(new JobOfferManageResource($job->fresh(self::RELATIONS)), 'Offre enregistrée en brouillon.');
    }

    public function show(JobOffer $job): JsonResponse
    {
        $this->authorize('manage', $job);

        return ApiResponse::success(new JobOfferManageResource($job->load(self::RELATIONS)->loadCount('applications')));
    }

    public function update(JobOfferRequest $request, JobOffer $job): JsonResponse
    {
        $this->authorize('edit', $job);

        if ($job->status === JobStatus::Suspended) {
            throw new ApiException('Offre suspendue par la modération : contactez notre équipe.', 'job_suspended', 422);
        }

        DB::transaction(function () use ($request, $job) {
            $job->fill(Arr::except($request->validated(), ['skills']));

            if ($job->isDirty('commune_id') && ! $request->has('quartier_id')) {
                $job->quartier_id = null;
            }

            $job->save();

            if ($request->has('skills')) {
                $this->syncSkills($job, $request->validated('skills'));
            }
        });

        if ($job->status === JobStatus::Published) {
            $this->scheduleReview($job);
        }

        return ApiResponse::success(new JobOfferManageResource($job->fresh(self::RELATIONS)), 'Offre mise à jour.');
    }

    public function publish(JobOffer $job, AuditLogger $audit): JsonResponse
    {
        $this->authorize('edit', $job);

        if (! in_array($job->status, [JobStatus::Draft, JobStatus::Closed], true)) {
            throw new ApiException('Cette offre ne peut pas être publiée dans son état actuel.', 'invalid_status', 422);
        }

        if ($job->application_deadline !== null && $job->application_deadline->isPast() && ! $job->application_deadline->isToday()) {
            throw new ApiException('La date limite est dépassée : modifiez-la avant de publier.', 'deadline_passed', 422);
        }

        $job->forceFill(['status' => JobStatus::Published, 'published_at' => $job->published_at ?? now(), 'closed_at' => null])->save();
        $audit->log('job.published', $job);
        $this->scheduleReview($job);

        return ApiResponse::success(new JobOfferManageResource($job->fresh(self::RELATIONS)), 'Offre publiée.');
    }

    public function close(JobOffer $job, AuditLogger $audit): JsonResponse
    {
        $this->authorize('manage', $job);

        if ($job->status !== JobStatus::Published) {
            throw new ApiException('Seule une offre publiée peut être clôturée.', 'invalid_status', 422);
        }

        $job->forceFill(['status' => JobStatus::Closed, 'closed_at' => now()])->save();
        $audit->log('job.closed', $job);

        return ApiResponse::success(new JobOfferManageResource($job->fresh(self::RELATIONS)), 'Offre clôturée. Elle n’apparaît plus dans les recherches.');
    }

    public function destroy(JobOffer $job): JsonResponse
    {
        $this->authorize('manage', $job);

        if ($job->status !== JobStatus::Draft || $job->applications()->exists()) {
            throw new ApiException('Seul un brouillon sans candidature peut être supprimé. Clôturez plutôt l’offre.', 'invalid_status', 422);
        }

        $job->delete();

        return ApiResponse::success(null, 'Brouillon supprimé.');
    }

    private function syncSkills(JobOffer $job, ?array $skills): void
    {
        if ($skills === null) {
            return;
        }

        $sync = [];

        foreach ($skills as $item) {
            $sync[Skill::findOrCreateByName($item['name'])->id] = ['required' => (bool) ($item['required'] ?? true)];
        }

        $job->skills()->sync($sync);
    }

    /** Examen de modération (règles + IA) après la réponse : l'éditeur n'attend pas l'IA. */
    /**
     * Examen après l'envoi de la réponse (l'appel à l'IA ne fait pas attendre le recruteur).
     * Exécuté une seule fois : une vérification humaine faite ensuite n'est jamais écrasée.
     */
    private function scheduleReview(JobOffer $job): void
    {
        $id = $job->id;
        $done = false;

        app()->terminating(function () use ($id, &$done) {
            if ($done) {
                return;
            }
            $done = true;

            $job = JobOffer::find($id);
            if ($job === null) {
                return;
            }

            try {
                app(JobReviewService::class)->review($job);
            } catch (Throwable $e) {
                report($e);
            }
        });
    }
}
