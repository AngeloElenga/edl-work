<?php

namespace App\Console\Commands;

use App\Services\AI\AiService;
use Illuminate\Console\Command;
use Throwable;

/**
 * Vérifie que chaque fournisseur d'IA configuré répond, et explique la cause la plus probable sinon.
 * Aucune clé n'est affichée.
 *
 *   php artisan ai:test
 */
class AiTestCommand extends Command
{
    protected $signature = 'ai:test';

    protected $description = 'Teste la connexion aux fournisseurs d’IA configurés (principal et secours)';

    public function handle(AiService $ai): int
    {
        $primary = config('ai.provider');
        $fallback = config('ai.fallback_provider');
        $this->line('Fournisseur principal : '.($primary ?: 'aucun').' · secours : '.($fallback ?: 'aucun'));
        $bundle = (string) config('services.ca_bundle');
        $this->line('Certificats : '.($bundle !== '' && is_file(str_starts_with($bundle, '/') || preg_match('/^[A-Za-z]:/', $bundle) ? $bundle : base_path($bundle)) ? $bundle : 'introuvables ('.($bundle ?: 'CA_BUNDLE vide').')'));

        $failures = 0;
        $tested = 0;
        foreach (array_unique(array_filter([$primary, $fallback])) as $provider) {
            if ($provider === 'none') {
                continue;
            }
            $driver = $ai->makeDriver($provider);
            if ($driver === null) {
                $this->warn("{$provider} : pas de clé (variable d’environnement vide) ou fournisseur inconnu.");
                $failures++;

                continue;
            }

            $tested++;
            try {
                $result = $driver->generate('Réponds uniquement par le mot OK.', 'Test de connexion.', 20);
                $this->info("{$provider} : OK ({$result->model}, ".trim(mb_substr($result->text, 0, 20)).')');
            } catch (Throwable $e) {
                $failures++;
                $this->error("{$provider} : échec — ".mb_substr($e->getMessage(), 0, 300));
                $this->line('  → '.$this->hint($e->getMessage()));
            }
        }

        if ($tested === 0 && $failures === 0) {
            $this->warn('Aucun fournisseur configuré : AI_PROVIDER vaut « none ».');
        }

        return $failures === 0 && $tested > 0 ? self::SUCCESS : self::FAILURE;
    }

    private function hint(string $message): string
    {
        return match (true) {
            str_contains($message, 'cURL error 60'), str_contains($message, 'SSL certificate') => 'PHP ne trouve pas les certificats racine : placez cacert.pem (https://curl.se/docs/caextract.html) dans storage/cacert.pem, ou indiquez son chemin dans CA_BUNDLE, puis php artisan config:clear.',
            str_contains($message, 'cURL error 6'), str_contains($message, 'cURL error 28'), str_contains($message, 'Could not resolve') => 'Pas de connexion Internet, ou le serveur du fournisseur ne répond pas.',
            str_contains($message, '401'), str_contains($message, '403') => 'Clé refusée : vérifiez la clé et le projet associé chez le fournisseur.',
            str_contains($message, '404') => 'Modèle introuvable : vérifiez le nom du modèle dans config/ai.php ou le .env.',
            str_contains($message, '429') => 'Quota gratuit atteint ou trop de requêtes : réessayez plus tard.',
            default => 'Consultez storage/logs/laravel.log pour le détail.',
        };
    }
}
