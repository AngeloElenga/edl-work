<?php

namespace App\Http\Controllers\Api\V1\AI;

use App\Enums\ConsentType;
use App\Enums\ContractType;
use App\Enums\EducationLevel;
use App\Enums\OrganizationRole;
use App\Enums\WorkplaceType;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Application;
use App\Models\Organization;
use App\Models\Resume;
use App\Services\AI\AiService;
use App\Services\AI\ResumeTextExtractor;
use App\Services\Consent\ConsentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Assistants IA (cahier §5.4, Phase 1). Ils proposent ; la personne relit, modifie et décide.
 * Aucune donnée personnelle n'est envoyée sans le consentement « ai_processing » de la personne concernée.
 */
class AssistantController extends Controller
{
    public function __construct(private readonly AiService $ai, private readonly ConsentService $consents) {}

    /** Brouillon d'offre d'emploi à partir d'un intitulé et de quelques notes. */
    public function jobDraft(Request $request, Organization $organization): JsonResponse
    {
        abort_unless($organization->hasRole($request->user(), OrganizationRole::Recruiter), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'contract_type' => ['nullable', Rule::enum(ContractType::class)],
            'workplace_type' => ['nullable', Rule::enum(WorkplaceType::class)],
        ], [], ['title' => 'intitulé', 'notes' => 'notes']);

        $context = array_filter([
            'Organisation : '.$organization->name.($organization->sector ? ' (secteur '.(config('edl.organizations.sectors')[$organization->sector] ?? $organization->sector).')' : ''),
            'Intitulé du poste : '.$data['title'],
            isset($data['contract_type']) ? 'Contrat : '.ContractType::from($data['contract_type'])->label() : null,
            isset($data['workplace_type']) ? 'Lieu de travail : '.WorkplaceType::from($data['workplace_type'])->label() : null,
            ! empty($data['notes']) ? "Notes du recruteur :\n".$data['notes'] : null,
        ]);

        $levels = implode(', ', array_map(fn (EducationLevel $level) => $level->value, EducationLevel::cases()));
        $answer = $this->ai->json('job_writing', $request->user(), <<<TXT
Tu aides une organisation de Kinshasa (RDC) à rédiger une offre d'emploi claire, en français simple et professionnel.
Ne demande jamais d'argent aux candidats. N'utilise aucun critère discriminatoire (âge, sexe, ethnie, religion, état civil).
N'invente pas de salaire ni d'avantages qui ne figurent pas dans les notes.
Format : {"description": "présentation du poste (3 à 6 phrases)", "missions": "liste à puces avec des tirets", "requirements": "profil recherché, liste à puces", "skills": [{"name": "compétence", "required": true}], "education_level": "une valeur parmi : {$levels} ou null", "experience_min_years": nombre ou null}
TXT, implode("\n", $context), 1500);

        $skills = collect((array) ($answer['skills'] ?? []))
            ->filter(fn ($skill) => is_array($skill) && is_string($skill['name'] ?? null) && mb_strlen(trim($skill['name'])) >= 2)
            ->map(fn ($skill) => ['name' => Str::limit(trim($skill['name']), 100, ''), 'required' => (bool) ($skill['required'] ?? false)])
            ->unique(fn ($skill) => Str::slug($skill['name']))
            ->take(12)
            ->values();

        return ApiResponse::success([
            'description' => Str::limit(trim((string) ($answer['description'] ?? '')), 10000, ''),
            'missions' => Str::limit(trim((string) ($answer['missions'] ?? '')), 5000, ''),
            'requirements' => Str::limit(trim((string) ($answer['requirements'] ?? '')), 5000, ''),
            'skills' => $skills,
            'education_level' => EducationLevel::tryFrom((string) ($answer['education_level'] ?? ''))?->value,
            'experience_min_years' => is_numeric($answer['experience_min_years'] ?? null) ? max(0, min(40, (int) $answer['experience_min_years'])) : null,
            'generated' => true,
        ], 'Proposition générée par l’IA : relisez et adaptez avant d’enregistrer.');
    }

    /** Lecture d'un CV : propose un titre, une présentation, des compétences, des expériences et des études. */
    public function readResume(Request $request, int $resume, ResumeTextExtractor $extractor): JsonResponse
    {
        $user = $request->user();
        $model = $user->resumes()->findOrFail($resume);

        if (! $this->consents->has($user, ConsentType::AiProcessing)) {
            throw new ApiException('Activez d’abord « Analyse de mon CV et de mon profil par l’intelligence artificielle » dans Paramètres › Confidentialité.', 'consent_required', 422);
        }

        $text = $extractor->extract($model);

        $answer = $this->ai->json('cv_parsing', $user, <<<'TXT'
Tu extrais les informations d'un CV pour pré-remplir un profil professionnel. N'invente rien : si une information est absente, utilise null ou une liste vide.
Dates au format "AAAA-MM" (mois 01 si seul l'année est connue).
Format : {"headline": "titre professionnel court", "bio": "présentation en 2 ou 3 phrases à la première personne", "skills": ["compétence"], "experiences": [{"position": "", "company_name": "", "location": "ville ou null", "start": "AAAA-MM", "end": "AAAA-MM ou null", "is_current": false, "description": "missions en 1 à 3 phrases ou null"}], "educations": [{"diploma": "", "institution": "", "field_of_study": "ou null", "start": "AAAA-MM ou null", "end": "AAAA-MM ou null"}]}
TXT, $text, 2500);

        $month = fn ($value) => is_string($value) && preg_match('/^(19|20)\d{2}-(0[1-9]|1[0-2])$/', $value) ? $value : null;
        $clean = fn ($value, int $max) => is_string($value) && trim($value) !== '' ? Str::limit(trim($value), $max, '') : null;

        return ApiResponse::success([
            'headline' => $clean($answer['headline'] ?? null, 150),
            'bio' => $clean($answer['bio'] ?? null, 2000),
            'skills' => collect((array) ($answer['skills'] ?? []))->filter(fn ($skill) => is_string($skill) && mb_strlen(trim($skill)) >= 2)->map(fn ($skill) => Str::limit(trim($skill), 100, ''))->unique()->take(20)->values(),
            'experiences' => collect((array) ($answer['experiences'] ?? []))->filter(fn ($item) => is_array($item) && $clean($item['position'] ?? null, 150) && $clean($item['company_name'] ?? null, 150) && $month($item['start'] ?? null))
                ->map(fn ($item) => [
                    'position' => $clean($item['position'], 150),
                    'company_name' => $clean($item['company_name'], 150),
                    'location' => $clean($item['location'] ?? null, 150),
                    'start' => $month($item['start']),
                    'end' => (bool) ($item['is_current'] ?? false) ? null : $month($item['end'] ?? null),
                    'is_current' => (bool) ($item['is_current'] ?? false) || $month($item['end'] ?? null) === null,
                    'description' => $clean($item['description'] ?? null, 2000),
                ])->take(15)->values(),
            'educations' => collect((array) ($answer['educations'] ?? []))->filter(fn ($item) => is_array($item) && $clean($item['diploma'] ?? null, 150) && $clean($item['institution'] ?? null, 150))
                ->map(fn ($item) => [
                    'diploma' => $clean($item['diploma'], 150),
                    'institution' => $clean($item['institution'], 150),
                    'field_of_study' => $clean($item['field_of_study'] ?? null, 150),
                    'start' => $month($item['start'] ?? null),
                    'end' => $month($item['end'] ?? null),
                ])->take(10)->values(),
            'generated' => true,
        ], 'Informations extraites par l’IA : vérifiez-les avant de les ajouter à votre profil.');
    }

    /** Résumé d'une candidature pour l'équipe de recrutement (jamais une décision). */
    public function applicationSummary(Request $request, Application $application): JsonResponse
    {
        $this->authorize('review', $application);
        $application->load(['jobOffer.skills', 'candidate.profile', 'candidate.skills', 'candidate.experiences', 'candidate.educations']);
        $candidate = $application->candidate;

        if (! $this->consents->has($candidate, ConsentType::AiProcessing)) {
            throw new ApiException('Le candidat n’a pas accepté l’analyse de son profil par l’IA : lisez sa candidature directement.', 'consent_required', 422);
        }

        $job = $application->jobOffer;
        // Données minimales et sans coordonnées ni nom : « le candidat ».
        $profile = implode("\n", array_filter([
            'Offre : '.$job->title,
            $job->requirements ? 'Profil recherché : '.Str::limit($job->requirements, 1500) : null,
            $job->skills->isNotEmpty() ? 'Compétences demandées : '.$job->skills->pluck('name')->implode(', ') : null,
            '---',
            $candidate->profile?->headline ? 'Titre du candidat : '.$candidate->profile->headline : null,
            $candidate->skills->isNotEmpty() ? 'Compétences : '.$candidate->skills->pluck('name')->implode(', ') : null,
            ...$candidate->experiences->map(fn ($e) => sprintf('Expérience : %s chez %s (%s – %s). %s', $e->position, $e->company_name, $e->start_date?->format('Y-m') ?? '?', $e->is_current ? 'en cours' : ($e->end_date?->format('Y-m') ?? '?'), Str::limit((string) $e->description, 300)))->all(),
            ...$candidate->educations->map(fn ($e) => sprintf('Études : %s, %s', $e->diploma, $e->institution))->all(),
            $application->cover_letter ? 'Lettre : '.Str::limit($application->cover_letter, 2000) : null,
            ...collect($application->answers ?? [])->filter()->map(fn ($answer, $i) => 'Réponse '.($i + 1).' : '.Str::limit((string) $answer, 500))->all(),
        ]));

        $answer = $this->ai->json('application_summary', $request->user(), <<<'TXT'
Tu aides un recruteur à lire une candidature. Résume objectivement, sans juger la personne et sans recommander d'embaucher ou de refuser.
Ne tiens compte d'aucun critère personnel (âge, sexe, origine, religion, état civil).
Format : {"summary": "4 phrases maximum", "strengths": ["point fort lié à l'offre"], "to_check": ["point à vérifier en entretien"]}
TXT, $profile, 900);

        $list = fn ($items) => collect((array) $items)->filter(fn ($item) => is_string($item) && trim($item) !== '')->map(fn ($item) => Str::limit(trim($item), 200, ''))->take(5)->values();

        return ApiResponse::success([
            'summary' => Str::limit(trim((string) ($answer['summary'] ?? '')), 1500, ''),
            'strengths' => $list($answer['strengths'] ?? []),
            'to_check' => $list($answer['to_check'] ?? []),
            'generated' => true,
        ]);
    }

    /** État des assistants pour l'interface (fournisseur configuré ou non). */
    public function status(): JsonResponse
    {
        return ApiResponse::success(['available' => $this->ai->available()]);
    }
}
