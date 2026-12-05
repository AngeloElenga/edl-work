<?php

namespace App\Http\Controllers\Api\V1\Trainings;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Trainings\LessonRequest;
use App\Http\Resources\Trainings\LessonManageResource;
use App\Http\Responses\ApiResponse;
use App\Models\Course;
use App\Models\CourseSection;
use App\Models\Lesson;
use App\Models\QuizQuestion;
use App\Services\AI\AiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Contenu d'une formation (§D.1–D.3, §D.7) : parties, leçons, documents, quiz et examens. */
class ContentController extends Controller
{
    /** Programme complet, avec les réponses des quiz (équipe uniquement). */
    public function outline(Course $course): JsonResponse
    {
        $this->authorize('teach', $course);
        $course->load(['sections', 'lessons.questions']);

        return ApiResponse::success([
            'sections' => $course->sections->map(fn (CourseSection $section) => ['id' => $section->id, 'title' => $section->title, 'position' => $section->position])->values(),
            'lessons' => LessonManageResource::collection($course->lessons),
        ]);
    }

    public function storeSection(Request $request, Course $course): JsonResponse
    {
        $this->authorize('editContent', $course);
        $data = $request->validate(['title' => ['required', 'string', 'min:2', 'max:150']], [], ['title' => 'titre']);

        $section = $course->sections()->create([...$data, 'position' => (int) $course->sections()->max('position') + 1]);

        return ApiResponse::created(['id' => $section->id, 'title' => $section->title, 'position' => $section->position], 'Partie ajoutée.');
    }

    public function updateSection(Request $request, CourseSection $section): JsonResponse
    {
        $this->authorize('editContent', $section->course);
        $section->update($request->validate(['title' => ['required', 'string', 'min:2', 'max:150']], [], ['title' => 'titre']));

        return ApiResponse::success(['id' => $section->id, 'title' => $section->title, 'position' => $section->position], 'Partie renommée.');
    }

    /** Supprimer une partie garde ses leçons (elles passent hors partie). */
    public function destroySection(CourseSection $section): JsonResponse
    {
        $this->authorize('editContent', $section->course);
        $section->delete();

        return ApiResponse::success(null, 'Partie supprimée. Ses leçons sont conservées.');
    }

    public function storeLesson(LessonRequest $request, Course $course): JsonResponse
    {
        $this->authorize('editContent', $course);
        $data = $this->clean($request->validated(), $course);

        $lesson = DB::transaction(function () use ($course, $data) {
            if (! empty($data['is_final_exam'])) {
                $course->lessons()->update(['is_final_exam' => false]);
            }

            $lesson = new Lesson([...$data, 'position' => (int) $course->lessons()->max('position') + 1]);
            $lesson->course()->associate($course)->save();

            return $lesson;
        });

        return ApiResponse::created(new LessonManageResource($lesson->load('questions')), 'Leçon ajoutée.');
    }

    public function updateLesson(LessonRequest $request, Lesson $lesson): JsonResponse
    {
        $this->authorize('editContent', $lesson->course);
        $data = $this->clean($request->validated(), $lesson->course);

        DB::transaction(function () use ($lesson, $data) {
            if (! empty($data['is_final_exam'])) {
                Lesson::where('course_id', $lesson->course_id)->whereKeyNot($lesson->id)->update(['is_final_exam' => false]);
            }

            $lesson->update($data);
        });

        return ApiResponse::success(new LessonManageResource($lesson->load('questions')), 'Leçon mise à jour.');
    }

    public function destroyLesson(Lesson $lesson): JsonResponse
    {
        $this->authorize('editContent', $lesson->course);

        if ($lesson->file_path) {
            Storage::disk('local')->delete($lesson->file_path);
        }
        $lesson->delete();

        return ApiResponse::success(null, 'Leçon supprimée.');
    }

    /** Document de cours (PDF, présentation, tableur…), stocké en privé : servi aux seuls inscrits. */
    public function uploadFile(Request $request, Lesson $lesson): JsonResponse
    {
        $this->authorize('editContent', $lesson->course);
        $request->validate([
            'file' => ['required', 'file', 'max:20480', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,odt,odp,ods,txt,zip,jpg,jpeg,png'],
        ], [], ['file' => 'document']);

        $file = $request->file('file');
        $old = $lesson->file_path;
        $path = $file->storeAs('course-files/'.$lesson->course->public_id, Str::random(40).'.'.$file->extension(), 'local');
        $lesson->forceFill(['file_path' => $path, 'file_name' => Str::limit($file->getClientOriginalName(), 200, '')])->save();

        if ($old) {
            Storage::disk('local')->delete($old);
        }

        return ApiResponse::success(new LessonManageResource($lesson->load('questions')), 'Document ajouté.');
    }

    public function removeFile(Lesson $lesson): JsonResponse
    {
        $this->authorize('editContent', $lesson->course);

        if ($lesson->file_path) {
            Storage::disk('local')->delete($lesson->file_path);
            $lesson->forceFill(['file_path' => null, 'file_name' => null])->save();
        }

        return ApiResponse::success(new LessonManageResource($lesson->load('questions')), 'Document retiré.');
    }

    public function downloadFile(Lesson $lesson)
    {
        $this->authorize('teach', $lesson->course);

        if (! $lesson->file_path) {
            throw new ApiException('Document introuvable.', 'not_found', 404);
        }

        return LearningController::streamLessonFile($lesson);
    }

    /** Ordre du programme : liste complète des leçons (et des parties). */
    public function reorder(Request $request, Course $course): JsonResponse
    {
        $this->authorize('editContent', $course);
        $data = $request->validate([
            'lessons' => ['required', 'array'],
            'lessons.*.id' => ['required', 'uuid'],
            'lessons.*.section_id' => ['nullable', 'integer'],
            'sections' => ['sometimes', 'array'],
            'sections.*' => ['integer'],
        ]);

        $lessons = $course->lessons()->get()->keyBy('public_id');
        $sections = $course->sections()->pluck('id')->all();

        DB::transaction(function () use ($data, $lessons, $sections) {
            foreach (array_values($data['lessons']) as $position => $item) {
                $lesson = $lessons->get($item['id']) ?? throw new ApiException('Leçon inconnue dans le programme.', 'invalid_lesson', 422);
                $section = $item['section_id'] ?? null;
                if ($section !== null && ! in_array((int) $section, $sections, true)) {
                    throw new ApiException('Partie inconnue dans le programme.', 'invalid_section', 422);
                }
                $lesson->forceFill(['position' => $position, 'section_id' => $section])->save();
            }

            foreach (array_values($data['sections'] ?? []) as $position => $id) {
                if (in_array((int) $id, $sections, true)) {
                    CourseSection::whereKey($id)->update(['position' => $position]);
                }
            }
        });

        return $this->outline($course);
    }

    /** Questions d'un quiz : remplacement complet de la liste. */
    public function questions(Request $request, Lesson $lesson): JsonResponse
    {
        $this->authorize('editContent', $lesson->course);

        if (! $lesson->isQuiz()) {
            throw new ApiException('Seul un quiz contient des questions.', 'not_a_quiz', 422);
        }

        $data = $request->validate([
            'questions' => ['present', 'array', 'max:100'],
            'questions.*.prompt' => ['required', 'string', 'min:3', 'max:2000'],
            'questions.*.kind' => ['required', Rule::in(QuizQuestion::KINDS)],
            'questions.*.options' => ['required', 'array', 'min:2', 'max:10'],
            'questions.*.options.*' => ['required', 'string', 'max:500'],
            'questions.*.correct' => ['required', 'array', 'min:1'],
            'questions.*.correct.*' => ['integer', 'min:0', 'max:9'],
            'questions.*.explanation' => ['nullable', 'string', 'max:2000'],
            'questions.*.points' => ['nullable', 'integer', 'min:1', 'max:10'],
        ], [], ['questions.*.prompt' => 'question', 'questions.*.options' => 'choix', 'questions.*.correct' => 'bonne réponse']);

        foreach ($data['questions'] as $index => $question) {
            $count = count($question['options']);
            $correct = array_unique($question['correct']);
            if (max($correct) >= $count) {
                throw new ApiException('Question '.($index + 1).' : la bonne réponse doit faire partie des choix.', 'invalid_question', 422, ["questions.{$index}.correct" => ['La bonne réponse doit faire partie des choix.']]);
            }
            if ($question['kind'] === 'single' && count($correct) !== 1) {
                throw new ApiException('Question '.($index + 1).' : une seule bonne réponse pour une question à choix unique.', 'invalid_question', 422, ["questions.{$index}.correct" => ['Une seule bonne réponse attendue.']]);
            }
        }

        DB::transaction(function () use ($lesson, $data) {
            $lesson->questions()->delete();
            foreach (array_values($data['questions']) as $position => $question) {
                $lesson->questions()->create([
                    'prompt' => $question['prompt'],
                    'kind' => $question['kind'],
                    'options' => array_values($question['options']),
                    'correct' => array_values(array_unique(array_map('intval', $question['correct']))),
                    'explanation' => $question['explanation'] ?? null,
                    'points' => $question['points'] ?? 1,
                    'position' => $position,
                ]);
            }
        });

        return ApiResponse::success(new LessonManageResource($lesson->load('questions')), 'Questions enregistrées.');
    }

    /**
     * Proposition de questions par l'IA à partir du contenu d'une leçon (§5.4, module D).
     * Rien n'est enregistré : le formateur relit, corrige et enregistre lui-même.
     */
    public function aiQuiz(Request $request, Lesson $lesson, AiService $ai): JsonResponse
    {
        $this->authorize('editContent', $lesson->course);
        $data = $request->validate([
            'source_lesson_id' => ['nullable', 'uuid'],
            'text' => ['nullable', 'string', 'max:20000'],
            'count' => ['nullable', 'integer', 'min:1', 'max:15'],
        ]);

        $source = $data['text'] ?? null;
        if ($source === null && ! empty($data['source_lesson_id'])) {
            $source = Lesson::where('course_id', $lesson->course_id)->where('public_id', $data['source_lesson_id'])->value('content');
        }
        $source ??= $lesson->course->lessons()->where('type', 'text')->whereNotNull('content')->pluck('content')->implode("\n\n");
        $source = trim(strip_tags((string) $source));

        if (mb_strlen($source) < 200) {
            throw new ApiException('Il faut un texte de cours d’au moins quelques paragraphes pour proposer des questions.', 'not_enough_content', 422);
        }

        $count = $data['count'] ?? 5;
        $system = <<<TXT
Tu aides un formateur en RDC à créer un quiz en français à partir de son cours.
Rédige {$count} questions claires, vérifiables dans le texte fourni, sans piège, de difficulté progressive.
Chaque question a 3 ou 4 choix. kind = "single" (une bonne réponse) ou "multiple" (plusieurs).
correct = indices (à partir de 0) des bonnes réponses. explanation = une phrase qui justifie la réponse.
Format : {"questions": [{"prompt": "", "kind": "single", "options": ["", "", ""], "correct": [0], "explanation": ""}]}
TXT;

        $answer = $ai->json('course_quiz', $request->user(), $system, mb_substr($source, 0, 12000), 2500);

        $questions = collect((array) ($answer['questions'] ?? []))
            ->filter(fn ($q) => is_array($q) && is_string($q['prompt'] ?? null) && is_array($q['options'] ?? null) && count($q['options']) >= 2)
            ->map(function (array $q) {
                $options = array_values(array_slice(array_map(fn ($o) => Str::limit(trim((string) $o), 500, ''), $q['options']), 0, 10));
                $correct = array_values(array_unique(array_filter(array_map('intval', (array) ($q['correct'] ?? [])), fn ($i) => $i >= 0 && $i < count($options))));
                $kind = ($q['kind'] ?? 'single') === 'multiple' && count($correct) > 1 ? 'multiple' : 'single';

                return [
                    'prompt' => Str::limit(trim($q['prompt']), 2000, ''),
                    'kind' => $kind,
                    'options' => $options,
                    'correct' => $kind === 'single' ? array_slice($correct, 0, 1) : $correct,
                    'explanation' => isset($q['explanation']) ? Str::limit(trim((string) $q['explanation']), 2000, '') : null,
                    'points' => 1,
                ];
            })
            ->filter(fn ($q) => $q['correct'] !== [])
            ->take(15)
            ->values();

        return ApiResponse::success(['questions' => $questions, 'generated' => true], 'Questions proposées : relisez-les avant d’enregistrer.');
    }

    private function clean(array $data, Course $course): array
    {
        if (array_key_exists('section_id', $data) && $data['section_id'] !== null
            && ! $course->sections()->whereKey($data['section_id'])->exists()) {
            throw new ApiException('Partie inconnue.', 'invalid_section', 422, ['section_id' => ['Partie inconnue.']]);
        }

        return $data;
    }
}
