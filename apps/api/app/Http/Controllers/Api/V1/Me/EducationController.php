<?php

namespace App\Http\Controllers\Api\V1\Me;

use App\Enums\EducationLevel;
use App\Http\Controllers\Controller;
use App\Http\Resources\EducationResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EducationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success(EducationResource::collection($request->user()->educations()->get()));
    }

    public function store(Request $request): JsonResponse
    {
        $education = $request->user()->educations()->create($this->validated($request));

        return ApiResponse::created(new EducationResource($education), 'Formation ajoutée.');
    }

    public function update(Request $request, int $education): JsonResponse
    {
        $model = $request->user()->educations()->findOrFail($education);
        $model->update($this->validated($request));

        return ApiResponse::success(new EducationResource($model), 'Formation mise à jour.');
    }

    public function destroy(Request $request, int $education): JsonResponse
    {
        $request->user()->educations()->findOrFail($education)->delete();

        return ApiResponse::success(null, 'Formation supprimée.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'institution' => ['required', 'string', 'max:150'],
            'diploma' => ['required', 'string', 'max:150'],
            'level' => ['nullable', Rule::enum(EducationLevel::class)],
            'field_of_study' => ['nullable', 'string', 'max:150'],
            'start_date' => ['nullable', 'date', 'after:1950-01-01'],
            'is_current' => ['required', 'boolean'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date', 'prohibited_if_accepted:is_current'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [
            'end_date.prohibited_if_accepted' => 'Une formation en cours n’a pas de date de fin.',
        ], [
            'institution' => 'établissement',
            'diploma' => 'diplôme',
            'start_date' => 'date de début',
            'end_date' => 'date de fin',
        ]);

        return $data + ['end_date' => null, 'start_date' => null];
    }
}
