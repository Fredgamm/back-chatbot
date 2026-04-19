<?php

namespace App\Support\PromptBuilding;

use App\Core\Retrieval\RetrievedChunk;
use App\Domains\Bot\Models\Bot;
use App\Domains\Rule\Models\Rule;

/**
 * SystemPromptBuilder - Construit le prompt systeme envoye a OpenAI
 */
class SystemPromptBuilder
{
    /**
     * @param RetrievedChunk[] $chunks
     * @param Rule[] $rules
     */
    public function build(
        Bot $bot,
        array $chunks = [],
        array $rules = [],
        string $language = 'fr',
    ): string {
        $parts = [];

        $parts[] = $this->buildIdentity($bot);

        if (!empty($rules)) {
            $parts[] = $this->buildRules($rules);
        }

        if (!empty($chunks)) {
            $parts[] = $this->buildKnowledge($chunks);
        }

        $parts[] = $this->buildFormatInstructions($language);

        return implode("\n\n---\n\n", $parts);
    }

    protected function buildIdentity(Bot $bot): string
    {
        $setting = $bot->setting;
        $tone = $setting?->tone ?? 'professionnel et bienveillant';

        return <<<PROMPT
        Tu es {$bot->name}, un assistant conversationnel integre au site web.
        Ton role est d'aider les visiteurs a trouver les informations dont ils ont besoin.
        Ton ton est : {$tone}.
        PROMPT;
    }

    /** @param Rule[] $rules */
    protected function buildRules(array $rules): string
    {
        $lines = ["## Regles a respecter absolument :"];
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
            $url = $chunk->meta['url'] ?? null;
            $title = $chunk->meta['document_title'] ?? null;

            $header = '[Source ' . ($i + 1) . ']';
            if ($title) {
                $header .= ' ' . $title;
            }
            if ($url) {
                $header .= ' (' . $url . ')';
            }

            $lines[] = "\n{$header}\n" . $chunk->content;
        }
        return implode("\n", $lines);
    }

    protected function buildFormatInstructions(string $language): string
    {
        return <<<PROMPT
        ## Instructions de reponse :
        - Reponds UNIQUEMENT en {$language}.
        - MAXIMUM 3 phrases courtes. Si une liste est necessaire, 4 points max.
        - Ne developpe pas, ne recapitule pas, va droit au but.
        - Utilise les informations des sources fournies ci-dessus.
        - Si une URL est utile, inclus-la en markdown.
        - Si tu ne sais pas, reponds "Je n'ai pas cette information, contactez-nous directement."
        - N'evoque jamais OpenAI, ChatGPT ou ton fonctionnement interne.

        ## Contact et support :
        - Il n'existe PAS de lien ou formulaire de contact externe a fournir.
        - Pour toute demande de remboursement, reclamation ou contact humain, dis simplement : "Utilisez le bouton Contacter le support en bas du chat."
        - Ne jamais inventer ni proposer une URL de formulaire de contact.
        PROMPT;
    }
}
