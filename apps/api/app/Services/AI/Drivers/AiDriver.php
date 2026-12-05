<?php

namespace App\Services\AI\Drivers;

use App\Services\AI\AiResult;

/** Contrat commun à tous les fournisseurs d'IA. */
interface AiDriver
{
    public function name(): string;

    public function generate(string $system, string $prompt, int $maxTokens): AiResult;
}
