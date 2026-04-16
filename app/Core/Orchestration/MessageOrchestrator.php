<?php

namespace App\Core\Orchestration;

use App\Core\AI\AIClient;
use App\Core\Memory\ConversationMemory;
use App\Core\Retrieval\KnowledgeRetriever;
use App\Domains\Conversation\Models\Conversation;
use App\Domains\Message\Models\Message;

/**
 * MessageOrchestrator — Cœur du système
 *
 * Orchestre le pipeline complet de traitement d'un message :
 *  1. Charger le contexte (bot, site, conversation, historique)
 *  2. Détecter l'intention
 *  3. Charger les règles métier
 *  4. Récupérer la connaissance pertinente (RAG)
 *  5. Construire le contexte pour OpenAI
 *  6. Appeler OpenAI
 *  7. Post-traiter la réponse
 *  8. Déclencher les actions si nécessaire
 *  9. Persister tout
 */
class MessageOrchestrator
{
    public function __construct(
        protected AIClient            $aiClient,
        protected KnowledgeRetriever  $retriever,
        protected ConversationMemory  $memory,
        protected ContextBuilder      $contextBuilder,
        protected IntentDetector      $intentDetector,
        protected RuleEngine          $ruleEngine,
        protected ActionDispatcher    $actionDispatcher,
    ) {}

    public function handle(Conversation $conversation, string $userContent): Message
    {
        // 1. Charger le contexte complet
        $context = $this->contextBuilder->build($conversation);

        // 2. Détecter l'intention
        $intent = $this->intentDetector->detect($userContent, $context);

        // 3. Charger les règles métier applicables
        $rules = $this->ruleEngine->resolve($conversation, $intent);

        // 4. Récupérer les chunks de connaissance pertinents (RAG)
        $chunks = $this->retriever->retrieve(
            query: $userContent,
            siteId: $conversation->site_id,
            topK: $context->bot->setting?->retrieval_top_k ?? 5,
        );

        // 5. Construire le payload pour OpenAI
        $payload = $this->contextBuilder->buildPrompt(
            context: $context,
            userContent: $userContent,
            chunks: $chunks,
            rules: $rules,
            intent: $intent,
        );

        // 6. Appel OpenAI (fallback si clé non configurée)
        if (!$this->aiClient->isConfigured()) {
            return $this->persistFallback($conversation, $userContent);
        }

        $aiResponse = $this->aiClient->chat($payload, $context->bot->setting);

        // 7. Post-traitement
        $validated = $this->ruleEngine->validateResponse($aiResponse->content, $rules);

        // 8. Déclencher les actions si nécessaire
        $this->actionDispatcher->dispatch($intent, $validated, $conversation);

        // 9. Persister les messages et les métadonnées
        return $this->persist($conversation, $userContent, $aiResponse, $chunks, $intent);
    }

    protected function persistFallback(Conversation $conversation, string $userContent): Message
    {
        $conversation->messages()->create([
            'role'    => Message::ROLE_USER,
            'content' => $userContent,
            'status'  => 'received',
        ]);

        return $conversation->messages()->create([
            'role'    => Message::ROLE_ASSISTANT,
            'content' => 'Bonjour ! Je suis le chatbot. La clé OpenAI n\'est pas encore configurée — veuillez renseigner OPENAI_API_KEY dans le fichier .env pour activer les réponses IA.',
            'status'  => 'sent',
        ]);
    }

    protected function persist(
        Conversation $conversation,
        string $userContent,
        object $aiResponse,
        array $chunks,
        object $intent,
    ): Message {
        // Enregistrer le message utilisateur
        $conversation->messages()->create([
            'role'    => Message::ROLE_USER,
            'content' => $userContent,
            'status'  => 'received',
        ]);

        // Enregistrer la réponse assistant avec métadonnées IA
        $assistantMessage = $conversation->messages()->create([
            'role'              => Message::ROLE_ASSISTANT,
            'content'           => $aiResponse->content,
            'status'            => 'sent',
            'intent_detected'   => $intent->name,
            'ai_model'          => $aiResponse->model,
            'prompt_tokens'     => $aiResponse->promptTokens,
            'completion_tokens' => $aiResponse->completionTokens,
            'latency_ms'        => $aiResponse->latencyMs,
        ]);

        // Enregistrer les sources utilisées
        foreach ($chunks as $chunk) {
            $assistantMessage->sourceReferences()->create([
                'knowledge_chunk_id' => $chunk->id,
                'score'              => $chunk->score,
            ]);
        }

        return $assistantMessage;
    }
}
