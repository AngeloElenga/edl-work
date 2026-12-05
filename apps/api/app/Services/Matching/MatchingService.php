<?php

namespace App\Services\Matching;

use App\Enums\Availability;
use App\Enums\EducationLevel;
use App\Enums\WorkplaceType;
use App\Models\JobOffer;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Support\Str;

/**
 * Correspondance candidat ↔ offre, expliquée critère par critère (cahier §4.1, §5.4).
 *
 * Calcul transparent et déterministe : compétences, expérience, études, distance, disponibilité.
 * Un critère inconnu (ex. pas de position) n'est ni compté ni pénalisant.
 * Le score aide à trier : il n'exclut jamais personne (règle non négociable n° 6).
 */
class MatchingService
{
    private const WEIGHTS = ['skills' => 40, 'experience' => 20, 'education' => 15, 'distance' => 15, 'availability' => 10];

    /** Vitesse moyenne retenue pour estimer un trajet à Kinshasa (km/h), embouteillages compris. */
    private const CITY_SPEED_KMH = 15;

    /**
     * Le candidat doit avoir ses relations chargées : profile, skills, experiences, educations.
     * L'offre : skills.
     *
     * @return array{score: int, level: string, level_label: string, criteria: list<array{key: string, label: string, score: int, max: int, detail: string}>}
     */
    public function match(User $candidate, JobOffer $job, bool $withTravelTime = false): array
    {
        $criteria = array_values(array_filter([
            $this->skills($candidate, $job),
            $this->experience($candidate, $job),
            $this->education($candidate, $job),
            $this->distance($candidate, $job, $withTravelTime),
            $this->availability($candidate),
        ]));

        $max = array_sum(array_column($criteria, 'max'));
        $score = $max > 0 ? (int) round(array_sum(array_column($criteria, 'score')) / $max * 100) : 0;

        [$level, $label] = match (true) {
            $score >= 75 => ['strong', 'Très bonne correspondance'],
            $score >= 50 => ['good', 'Bonne correspondance'],
            $score >= 30 => ['partial', 'Correspondance partielle'],
            default => ['weak', 'Correspondance faible'],
        };

        return ['score' => $score, 'level' => $level, 'level_label' => $label, 'criteria' => $criteria];
    }

    private function skills(User $candidate, JobOffer $job): ?array
    {
        if ($job->skills->isEmpty()) {
            return null;
        }

        $mine = $candidate->skills->map(fn ($skill) => Str::slug($skill->name))->all();
        $total = 0;
        $got = 0;
        $matched = [];
        $missing = [];

        foreach ($job->skills as $skill) {
            $weight = $skill->pivot->required ? 2 : 1;
            $total += $weight;
            if (in_array(Str::slug($skill->name), $mine, true)) {
                $got += $weight;
                $matched[] = $skill->name;
            } elseif ($skill->pivot->required) {
                $missing[] = $skill->name;
            }
        }

        $detail = $matched ? 'Compétences en commun : '.implode(', ', $matched).'.' : 'Aucune des compétences demandées n’apparaît dans le profil.';
        if ($missing) {
            $detail .= ' À acquérir : '.implode(', ', $missing).'.';
        }

        return $this->criterion('skills', 'Compétences', $got / $total, $detail);
    }

    private function experience(User $candidate, JobOffer $job): ?array
    {
        $required = (int) $job->experience_min_years;
        $years = $this->yearsOfExperience($candidate);

        if ($required === 0) {
            return $candidate->experiences->isEmpty() ? null : $this->criterion('experience', 'Expérience', 1, sprintf('%s d’expérience, aucun minimum demandé.', $this->years($years)));
        }

        return $this->criterion('experience', 'Expérience', min(1, $years / $required), sprintf('%s d’expérience pour %s demandé%s.', $this->years($years), $this->years($required), $required > 1 ? 's' : ''));
    }

    private function education(User $candidate, JobOffer $job): ?array
    {
        if ($job->education_level === null || $job->education_level === EducationLevel::None) {
            return null;
        }

        $ranks = array_flip(array_map(fn (EducationLevel $level) => $level->value, EducationLevel::cases()));
        $best = $candidate->educations
            ->map(fn ($education) => $education->level)
            ->filter()
            ->sortByDesc(fn (EducationLevel $level) => $ranks[$level->value])
            ->first();

        if ($best === null) {
            return $this->criterion('education', 'Niveau d’études', 0, sprintf('Niveau demandé : %s. Aucun diplôme renseigné dans le profil.', $job->education_level->label()));
        }

        $ok = $ranks[$best->value] >= $ranks[$job->education_level->value];

        return $this->criterion('education', 'Niveau d’études', $ok ? 1 : 0.4, sprintf('%s pour %s demandé.', $best->label(), $job->education_level->label()));
    }

    private function distance(User $candidate, JobOffer $job, bool $withTravelTime): ?array
    {
        if ($job->workplace_type === WorkplaceType::Remote) {
            return $this->criterion('distance', 'Distance', 1, 'Poste en télétravail : la distance ne compte pas.');
        }

        $profile = $candidate->profile;
        if ($profile?->latitude === null || $job->latitude === null) {
            return $this->areaProximity($profile, $job);
        }

        $km = $this->kilometres((float) $profile->latitude, (float) $profile->longitude, (float) $job->latitude, (float) $job->longitude);
        $ratio = match (true) {
            $km <= 5 => 1.0,
            $km <= 10 => 0.8,
            $km <= 20 => 0.55,
            $km <= 40 => 0.25,
            default => 0.0,
        };

        $detail = sprintf('Environ %s km à vol d’oiseau.', number_format($km, 1, ',', ' '));
        if ($withTravelTime) {
            $detail .= sprintf(' Trajet estimé : %d min (estimation, selon la circulation).', (int) max(5, round($km * 1.3 / self::CITY_SPEED_KMH * 60 / 5) * 5));
        }

        return $this->criterion('distance', 'Distance', $ratio, $detail);
    }

    /**
     * Sans positions précises : proximité par commune et par ville du référentiel.
     * Critère inconnu (non compté) si l'une des deux localisations manque.
     */
    private function areaProximity(?UserProfile $profile, JobOffer $job): ?array
    {
        if ($profile?->city_id === null || $job->city_id === null) {
            return null;
        }

        $jobCity = $job->relationLoaded('city') ? $job->city?->name : null;

        if ((int) $profile->city_id !== (int) $job->city_id) {
            return $this->criterion('distance', 'Distance', 0, $jobCity ? "Le poste est à {$jobCity}, une autre ville que la vôtre." : 'Le poste est dans une autre ville que la vôtre.');
        }

        if ($profile->commune_id !== null && (int) $profile->commune_id === (int) $job->commune_id) {
            return $this->criterion('distance', 'Distance', 1, 'Même commune (position précise non renseignée).');
        }

        return $this->criterion('distance', 'Distance', 0.6, ($jobCity ? "Même ville ({$jobCity})" : 'Même ville').', commune différente ou non précisée.');
    }

    private function availability(User $candidate): ?array
    {
        $availability = $candidate->profile?->availability;
        if ($availability === null) {
            return null;
        }

        $ratio = match ($availability) {
            Availability::Immediate, Availability::WithinMonth => 1.0,
            Availability::OpenToOffers => 0.6,
            Availability::NotAvailable => 0.0,
        };

        return $this->criterion('availability', 'Disponibilité', $ratio, $availability->label().'.');
    }

    public function yearsOfExperience(User $candidate): float
    {
        $months = $candidate->experiences->sum(function ($experience) {
            if ($experience->start_date === null) {
                return 0;
            }
            $end = $experience->is_current || $experience->end_date === null ? now() : $experience->end_date;

            return max(0, $experience->start_date->diffInMonths($end));
        });

        return round($months / 12, 1);
    }

    public function kilometres(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    private function criterion(string $key, string $label, float $ratio, string $detail): array
    {
        $max = self::WEIGHTS[$key];

        return ['key' => $key, 'label' => $label, 'score' => (int) round($max * max(0, min(1, $ratio))), 'max' => $max, 'detail' => $detail];
    }

    private function years(float $years): string
    {
        $value = rtrim(rtrim(number_format($years, 1, ',', ''), '0'), ',');

        return $value.' an'.($years >= 2 ? 's' : '');
    }
}
