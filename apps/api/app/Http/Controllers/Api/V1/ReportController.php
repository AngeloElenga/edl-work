<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Course;
use App\Models\JobOffer;
use App\Models\Organization;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Signaler un profil, une organisation ou une offre. Le signalé n'est jamais informé de l'auteur.
 */
class ReportController extends Controller
{
    private const DAILY_LIMIT = 10;

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'subject_type' => ['required', Rule::in(array_keys(Report::SUBJECTS))],
            'subject_id' => ['required', 'string', 'max:64'],
            'reason' => ['required', Rule::enum(ReportReason::class)],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [], ['reason' => 'motif']);

        $user = $request->user();
        $subject = $this->findSubject($request->string('subject_type')->toString(), $request->string('subject_id')->toString());

        if ($subject instanceof User && $subject->is($user)) {
            throw new ApiException('Vous ne pouvez pas vous signaler vous-même.', 'invalid_report', 422);
        }

        if (Report::where('reporter_id', $user->id)->where('created_at', '>', now()->subDay())->count() >= self::DAILY_LIMIT) {
            throw new ApiException('Vous avez atteint la limite de signalements pour aujourd’hui.', 'too_many_requests', 429);
        }

        $duplicate = Report::where('reporter_id', $user->id)
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', $subject->getKey())
            ->where('status', ReportStatus::Open->value)
            ->exists();

        if ($duplicate) {
            throw new ApiException('Vous avez déjà signalé cet élément. Notre équipe l’examine.', 'already_reported', 409);
        }

        Report::create([
            'reporter_id' => $user->id,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'reason' => $request->string('reason')->toString(),
            'description' => $request->input('description'),
        ]);

        return ApiResponse::created(null, 'Merci. Votre signalement a été transmis à notre équipe.');
    }

    private function findSubject(string $type, string $id): User|Organization|JobOffer|Course|\App\Models\Mission
    {
        $model = match ($type) {
            'user' => User::where('edl_id', strtoupper($id))->orWhere('public_id', $id)->first(),
            'organization' => Organization::where('public_id', $id)->orWhere('slug', $id)->first(),
            'job' => JobOffer::where('public_id', $id)->orWhere('slug', $id)->first(),
            'course' => Course::where('public_id', $id)->orWhere('slug', $id)->first(),
            'mission' => \App\Models\Mission::where('public_id', $id)->orWhere('slug', $id)->first(),
        };

        return $model ?? throw new ApiException('Élément introuvable.', 'not_found', 404);
    }
}
