<?php

namespace App\Support\PromptBuilding;

use App\Core\Retrieval\RetrievedChunk;
use App\Domains\Bot\Models\Bot;
use App\Domains\Rule\Models\Rule;

/**
 * SystemPromptBuilder — Construit le prompt système envoyé à OpenAI
 *
 * Assemble :
 * - L'identité du bot (nom, ton, rôle)
 * - Les règles métier actives
 * - Les chunks de connaissance pertinents
 * - Les consignes de format
 */
class SystemPromptBuilder
{
    /**
     * @param RetrievedChunk[] $chunks
     * @param Rule[]           $rules
     */
    public function build(
        Bot    $bot,
        array  $chunks = [],
        array  $rules = [],
        string $language = 'fr',
    ): string {
        $parts = [];

        // 1. Identité et rôle
        $parts[] = $this->buildIdentity($bot);

        // 2. Règles métier
        if (!empty($rules)) {
            $parts[] = $this->buildRules($rules);
        }

        // 3. Connaissance contextuelle
        if (!empty($chunks)) {
            $parts[] = $this->buildKnowledge($chunks);
        }

        // 4. Instructions de format
        $parts[] = $this->buildFormatInstructions($language);

        return implode("\n\n---\n\n", $parts);
    }

    protected function buildIdentity(Bot $bot): string
    {
        $setting = $bot->setting;
        $tone    = $setting?->tone ?? 'professionnel et bienveillant';

        return <<<PROMPT
        Tu es {$bot->name}, un assistant conversationnel intégré au site web.
        Ton rôle est d'aider les visiteurs à trouver les informations dont ils ont besoin.
        Ton ton est : {$tone}.
        PROMPT;
    }

    /** @param Rule[] $rules */
    protected function buildRules(array $rules): string
    {
        $lines = ["## Règles à respecter absolument :"];
        foreach ($rules as $rule) {
            $lines[] = "- {$rule->instruction}";
        }
        return implode("\n", $lines);
    }

    /** @param RetrievedChunk[] $chunks */
    protected function buildKnowledge(array $chunks): string
    {
        $lines = ["## Informations disponibles sur ce site :"];
        foreach ($chunks as $i => $chunk) {
            $lines[] = "\n[Source " . ($i + 1) . "]\n" . $chunk->content;
        }
        return implode("\n", $lines);
    }

    protected function buildFormatInstructions(string $language): string
    {
        return <<<PROMPT
        ## Instructions de réponse :
        - Réponds uniquement en {$language}.
        - Sois concis et précis (3-5 phrases maximum sauf si besoin de détail).
        - Si tu ne sais pas, dis-le honnêtement.
        - Ne mentionne jamais que tu es basé sur ChatGPT ou OpenAI.
        - Ne réponds pas aux questions hors périmètre du site.
        PROMPT;
    }
}
