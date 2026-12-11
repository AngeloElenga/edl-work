<?php

namespace App\Services\Marketplace;

use App\Enums\MissionWorkplace;
use App\Enums\ProviderAvailability;
use App\Models\Mission;
use App\Models\ProviderProfile;
use App\Services\Matching\MatchingService;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Correspondance mission ↔ prestataire, expliquée critère par critère (cahier §5.4, module C).
 * Calcul transparent : catégorie, compétences, zone d'intervention, réputation, disponibilité.
 * Un critère inconnu n'est ni compté ni pénalisant. Le score aide à trier ; le client choisit.
 */
class ServiceMatchingService
{
    private const WEIGHTS = ['category' => 25, 'skills' => 30, 'area' => 20, 'reputation' => 15, 'availability' => 10];

    public function __construct(private readonly MatchingService $geo) {}

    /**
     * Le profil doit avoir : categories, user.skills ; la mission : skills, city.
     *
     * @return array{score: int, level: string, level_label: string, criteria: list<array>}
     */
    public function match(ProviderProfile $provider, Mission $mission): array
    {
        $criteria = array_values(array_filter([
            $this->category($provider, $mission),
            $this->skills($provider, $mission),
            $this->area($provider, $mission),
            $this->reputation($provider),
            $this->availability($provider),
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

    /** @return Collection<int, array{provider: ProviderProfile, match: array}> */
    public function providersFor(Mission $mission, int $limit = 10): Collection
    {
        $skillIds = $mission->skills->pluck('id');

        return ProviderProfile::listed()
            ->with(['user.profile', 'user.skills', 'categories', 'city'])
            ->where('user_id', '!=', $mission->client_id)
            ->when($mission->organization_id, fn ($q) => $q->whereDoesntHave('user.organizations', fn ($o) => $o->whereKey($mission->organization_id)))
            ->where(fn ($q) => $q
                ->when($mission->category_id, fn ($c) => $c->whereHas('categories', fn ($k) => $k->whereKey($mission->category_id)))
                ->when($skillIds->isNotEmpty(), fn ($c) => $c->orWhereHas('user.skills', fn ($s) => $s->whereIn('skills.id', $skillIds))))
            ->limit(200)
            ->get()
            ->map(fn (ProviderProfile $provider) => ['provider' => $provider, 'match' => $this->match($provider, $mission)])
            ->sortByDesc(fn ($row) => $row['match']['score'])
            ->take($limit)
            ->values();
    }

    /** @return Collection<int, array{mission: Mission, match: array}> */
    public function missionsFor(ProviderProfile $provider, int $limit = 20): Collection
    {
        $categoryIds = $provider->categories->pluck('id');
        $skillIds = $provider->user->skills->pluck('id');

        if ($categoryIds->isEmpty() && $skillIds->isEmpty()) {
            return collect();
        }

        return Mission::listed()
            ->with(['skills', 'category', 'city', 'commune', 'organization'])
            ->where('client_id', '!=', $provider->user_id)
            ->whereDoesntHave('quotes', fn ($q) => $q->where('provider_id', $provider->user_id))
            ->where(fn ($q) => $q
                ->when($categoryIds->isNotEmpty(), fn ($c) => $c->whereIn('category_id', $categoryIds))
                ->when($skillIds->isNotEmpty(), fn ($c) => $c->orWhereHas('skills', fn ($s) => $s->whereIn('skills.id', $skillIds))))
            ->latest('published_at')
            ->limit(200)
            ->get()
            ->reject(fn (Mission $mission) => $mission->isOwnFor($provider->user))
            ->map(fn (Mission $mission) => ['mission' => $mission, 'match' => $this->match($provider, $mission)])
            ->sortByDesc(fn ($row) => $row['match']['score'])
            ->take($limit)
            ->values();
    }

    private function category(ProviderProfile $provider, Mission $mission): ?array
    {
        if ($mission->category_id === null) {
            return null;
        }

        $ok = $provider->categories->contains('id', $mission->category_id);

        return $this->criterion('category', 'Domaine', $ok ? 1 : 0, $ok ? 'Le prestataire intervient dans ce domaine.' : 'Domaine différent de ceux du prestataire.');
    }

    private function skills(ProviderProfile $provider, Mission $mission): ?array
    {
        if ($mission->skills->isEmpty()) {
            return null;
        }

        $have = $provider->user->skills->map(fn ($skill) => Str::slug($skill->name))->all();
        $matched = $mission->skills->filter(fn ($skill) => in_array(Str::slug($skill->name), $have, true));
        $ratio = $matched->count() / $mission->skills->count();

        return $this->criterion('skills', 'Compétences', $ratio, $matched->isEmpty()
            ? 'Aucune des compétences demandées n’apparaît sur le profil.'
            : $matched->count().' compétence(s) sur '.$mission->skills->count().' : '.$matched->pluck('name')->implode(', ').'.');
    }

    private function area(ProviderProfile $provider, Mission $mission): ?array
    {
        if ($mission->workplace === MissionWorkplace::Remote) {
            return $this->criterion('area', 'Zone d’intervention', $provider->works_remotely ? 1 : 0.6, $provider->works_remotely ? 'Mission à distance : le prestataire travaille à distance.' : 'Mission à distance.');
        }

        $profile = $provider->user->profile;
        if ($mission->latitude !== null && $profile?->latitude !== null) {
            $km = $this->geo->kilometres((float) $profile->latitude, (float) $profile->longitude, (float) $mission->latitude, (float) $mission->longitude);
            $radius = $provider->travel_radius_km ?? 15;
            $ratio = $km <= $radius ? 1.0 : ($km <= $radius * 2 ? 0.5 : 0.0);

            return $this->criterion('area', 'Zone d’intervention', $ratio, sprintf('Environ %s km (se déplace jusqu’à %d km).', number_format($km, 1, ',', ' '), $radius));
        }

        if ($provider->city_id === null || $mission->city_id === null) {
            return null;
        }

        if ((int) $provider->city_id !== (int) $mission->city_id) {
            return $this->criterion('area', 'Zone d’intervention', 0.1, 'Le prestataire est basé dans une autre ville.');
        }

        $sameCommune = $provider->commune_id !== null && (int) $provider->commune_id === (int) $mission->commune_id;

        return $this->criterion('area', 'Zone d’intervention', $sameCommune ? 1 : 0.7, $sameCommune ? 'Même commune.' : 'Même ville.');
    }

    private function reputation(ProviderProfile $provider): array
    {
        if ($provider->rating_count === 0) {
            return $this->criterion('reputation', 'Réputation', 0.5, $provider->completed_contracts > 0
                ? $provider->completed_contracts.' mission(s) terminée(s), pas encore d’avis publié.'
                : 'Nouveau sur la plateforme : pas encore d’avis.');
        }

        $ratio = max(0, min(1, ((float) $provider->rating_avg - 1) / 4));

        return $this->criterion('reputation', 'Réputation', $ratio, sprintf('%s/5 sur %d avis, %d mission(s) terminée(s).', number_format((float) $provider->rating_avg, 1, ',', ''), $provider->rating_count, $provider->completed_contracts));
    }

    private function availability(ProviderProfile $provider): array
    {
        $ratio = match ($provider->availability) {
            ProviderAvailability::Available => 1.0,
            ProviderAvailability::Busy => 0.5,
            ProviderAvailability::Unavailable => 0.0,
        };

        return $this->criterion('availability', 'Disponibilité', $ratio, $provider->availability->label().'.');
    }

    private function criterion(string $key, string $label, float $ratio, string $detail): array
    {
        $max = self::WEIGHTS[$key];

        return ['key' => $key, 'label' => $label, 'score' => (int) round($max * max(0, min(1, $ratio))), 'max' => $max, 'detail' => $detail];
    }
}
