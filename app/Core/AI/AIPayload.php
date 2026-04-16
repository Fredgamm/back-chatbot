<?php

namespace App\Core\AI;

/**
 * AIPayload — Représente le contexte complet envoyé à OpenAI
 */
class AIPayload
{
    /** @param array<array{role: string, content: string}> $messages */
    public function __construct(
        public readonly string $systemPrompt,
        public readonly array  $messages = [],
    ) {}

    /** @return array<array{role: string, content: string}> */
    public function toMessages(): array
    {
        return [
            ['role' => 'system', 'content' => $this->systemPrompt],
            ...$this->messages,
        ];
    }
}
