<?php

namespace App\Console\Commands;

use App\Enums\FeatureMode;
use App\Services\Features\Features;
use Illuminate\Console\Command;

/**
 * Voir ou changer les interrupteurs depuis le serveur, sans passer par l'administration.
 *
 *   php artisan features              → liste
 *   php artisan features skills on    → ouvre EDL Skills à tous
 */
class FeaturesCommand extends Command
{
    protected $signature = 'features {key? : clé de la fonctionnalité} {mode? : off, pilot ou on}';

    protected $description = 'Affiche ou modifie les interrupteurs de fonctionnalités';

    public function handle(Features $features): int
    {
        $key = $this->argument('key');
        $mode = $this->argument('mode');

        if ($key !== null && $mode !== null) {
            if (! $features->exists($key)) {
                $this->error("Fonctionnalité inconnue : {$key}");

                return self::FAILURE;
            }

            $value = FeatureMode::tryFrom($mode);

            if ($value === null) {
                $this->error('Mode invalide : utilisez off, pilot ou on.');

                return self::FAILURE;
            }

            $features->setMode($key, $value);
            $this->info("{$key} : {$value->label()}");

            return self::SUCCESS;
        }

        $rows = collect($features->catalog())
            ->filter(fn ($definition, $k) => $key === null || $k === $key)
            ->map(fn ($definition, $k) => [$definition['module'], $k, $features->mode($k)->label(), $definition['label']])
            ->values()
            ->all();

        $this->table(['Module', 'Clé', 'État', 'Description'], $rows);

        return self::SUCCESS;
    }
}
