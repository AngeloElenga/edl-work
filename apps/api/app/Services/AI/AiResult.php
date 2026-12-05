<?php

namespace App\Services\AI;

final readonly class AiResult
{
    public function __construct(
        public string $text,
        public int $inputTokens,
        public int $outputTokens,
        public ?string $model,
    ) {}
}
