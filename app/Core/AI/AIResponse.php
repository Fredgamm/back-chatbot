<?php

namespace App\Core\AI;

/**
 * AIResponse — Réponse normalisée d'OpenAI
 */
readonly class AIResponse
{
    public function __construct(
        public string $content,
        public string $model,
        public int    $promptTokens,
        public int    $completionTokens,
        public int    $latencyMs,
    ) {}

    public function totalTokens(): int
    {
        return $this->promptTokens + $this->completionTokens;
    }
}
