<?php

namespace App\Core\Orchestration;

use App\Core\AI\AIPayload;
use App\Core\Memory\ConversationMemory;
use App\Core\Retrieval\RetrievedChunk;
use App\Domains\Conversation\Models\Conversation;
use App\Domains\Rule\Models\Rule;
use App\Support\PromptBuilding\SystemPromptBuilder;

/**
 * ContextBuilder — Assembleur du contexte complet pour OpenAI
 *
 * Construit :
 * - L'objet contexte enrichi (bot, site, mémoire)
 * - Le prompt système final
 * - Les messages historiques pour le modèle
 */
class ContextBuilder
{
    public function __construct(
        protected ConversationMemory  $memory,
        protected SystemPromptBuilder $promptBuilder,
    ) {}

    /**
     * Charger et enrichir le contexte de la conversation.
     */
    public function build(Conversation $conversation): object
    {
        $conversation->load(['bot.setting', 'bot.profile', 'site']);

        return (object) [
            'bot'            => $conversation->bot,
            'site'           => $conversation->site,
            'conversation'   => $conversation,
            'shortMemory'    => $this->memory->getShortMemory($conversation),
            'businessMemory' => $this->memory->getBusinessMemory($conversation),
            'sessionMemory'  => $this->memory->getSessionMemory($conversation),
        ];
    }

    /**
     * Construire le payload complet pour OpenAI.
     *
     * @param RetrievedChunk[] $chunks
     * @param Rule[]           $rules
     */
    public function buildPrompt(
        object $context,
        string $userContent,
        array  $chunks,
        array  $rules,
        object $intent,
    ): AIPayload {
        $systemPrompt = $this->promptBuilder->build(
            bot:      $context->bot,
            chunks:   $chunks,
            rules:    $rules,
            language: $context->conversation->language,
        );

        // Historique des messages pour le modèle (court terme)
        $messages = $context->shortMemory;

        // Ajouter le message utilisateur actuel
        $messages[] = ['role' => 'user', 'content' => $userContent];

        return new AIPayload(
            systemPrompt: $systemPrompt,
            messages:     $messages,
        );
    }
}
