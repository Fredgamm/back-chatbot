<?php

namespace App\Core\AI;

class AIPayload
{
    /** @param array<array{role: string, content: string}> $messages */
    public function __construct(
        public readonly string  $systemPrompt,
        public readonly array   $messages   = [],
        public readonly ?int    $maxTokens  = null,
        public readonly ?string $model      = null,
        public readonly ?float  $temperature = null,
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
