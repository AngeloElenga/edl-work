<?php

namespace App\Http\Controllers\Api\V1\Me;

use App\Enums\EmploymentType;
use App\Http\Controllers\Controller;
use App\Http\Resources\ExperienceResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Expériences de l'utilisateur. Chacun ne voit et ne modifie que les siennes.
 */
class ExperienceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success(ExperienceResource::collection($request->user()->experiences()->with('commune')->get()));
    }

    public function store(Request $request): JsonResponse
    {
        $experience = $request->user()->experiences()->create($this->validated($request));

        return ApiResponse::created(new ExperienceResource($experience->load('commune')), 'Expérience ajoutée.');
    }

    public function update(Request $request, int $experience): JsonResponse
    {
        $model = $request->user()->experiences()->findOrFail($experience);
        $model->update($this->validated($request));

        return ApiResponse::success(new ExperienceResource($model->load('commune')), 'Expérience mise à jour.');
    }

    public function destroy(Request $request, int $experience): JsonResponse
    {
        $request->user()->experiences()->findOrFail($experience)->delete();

        return ApiResponse::success(null, 'Expérience supprimée.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'position' => ['required', 'string', 'max:150'],
            'company_name' => ['required', 'string', 'max:150'],
            'commune_id' => ['nullable', 'integer', 'exists:communes,id'],
            'location' => ['nullable', 'string', 'max:150'],
            'employment_type' => ['nullable', Rule::enum(EmploymentType::class)],
            'description' => ['nullable', 'string', 'max:2000'],
            'start_date' => ['required', 'date', 'before_or_equal:today', 'after:1950-01-01'],
            'is_current' => ['required', 'boolean'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date', 'before_or_equal:today', 'prohibited_if_accepted:is_current', 'required_if_declined:is_current'],
        ], [
            'end_date.prohibited_if_accepted' => 'Une expérience en cours n’a pas de date de fin.',
            'end_date.required_if_declined' => 'Indiquez la date de fin, ou cochez « poste actuel ».',
        ], [
            'position' => 'poste',
            'company_name' => 'entreprise',
            'start_date' => 'date de début',
            'end_date' => 'date de fin',
        ]);

        return $data + ['end_date' => null];
    }
}
