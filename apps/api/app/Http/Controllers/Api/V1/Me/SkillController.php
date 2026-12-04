<?php

namespace App\Http\Controllers\Api\V1\Me;

use App\Enums\SkillLevel;
use App\Http\Controllers\Controller;
use App\Http\Resources\SkillResource;
use App\Http\Responses\ApiResponse;
use App\Models\Skill;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SkillController extends Controller
{
    /** Suggestions pour la saisie (public). */
    public function search(Request $request): JsonResponse
    {
        $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $term = Str::slug((string) $request->input('q'));

        $skills = Skill::query()
            ->when($term !== '', fn ($query) => $query->where('slug', 'like', $term.'%'))
            ->orderBy('name')
            ->limit(20)
            ->get();

        return ApiResponse::success(SkillResource::collection($skills));
    }

    /** Remplace la liste des compétences de l'utilisateur. */
    public function sync(Request $request): JsonResponse
    {
        $request->validate([
            'skills' => ['present', 'array', 'max:30'],
            'skills.*.name' => ['required', 'string', 'min:2', 'max:100'],
            'skills.*.level' => ['required', Rule::enum(SkillLevel::class)],
        ]);

        $user = $request->user();

        DB::transaction(function () use ($request, $user) {
            $sync = [];

            foreach ($request->input('skills') as $item) {
                $skill = Skill::findOrCreateByName($item['name']);
                $sync[$skill->id] = ['level' => $item['level']];
            }

            $user->skills()->sync($sync);
        });

        return ApiResponse::success(SkillResource::collection($user->skills()->get()), 'Compétences mises à jour.');
    }
}
