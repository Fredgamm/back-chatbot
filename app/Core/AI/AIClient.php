<?php

namespace App\Core\AI;

use App\Domains\Bot\Models\BotSetting;
use Illuminate\Support\Facades\Log;
use OpenAI\Laravel\Facades\OpenAI;

/**
 * AIClient — Couche d'abstraction OpenAI
 *
 * Centralise tous les appels à OpenAI :
 * - Construction des requêtes
 * - Choix du modèle
 * - Gestion des erreurs
 * - Tracking des coûts
 * - Logging
 */
class AIClient
{
    public function chat(AIPayload $payload, ?BotSetting $setting = null): AIResponse
    {
        $model       = $payload->model       ?? $setting?->ai_model    ?? config('openai.default_model', 'gpt-4o');
        $temperature = $payload->temperature ?? $setting?->temperature  ?? 0.7;
        $maxTokens   = $payload->maxTokens   ?? $setting?->max_tokens   ?? 700;

        $start = microtime(true);

        try {
            $response = OpenAI::chat()->create([
                'model'       => $model,
                'messages'    => $payload->toMessages(),
                'temperature' => $temperature,
                'max_tokens'  => $maxTokens,
            ]);

            $latencyMs = (int) ((microtime(true) - $start) * 1000);

            return new AIResponse(
                content:          $response->choices[0]->message->content,
                model:            $response->model,
                promptTokens:     $response->usage->promptTokens,
                completionTokens: $response->usage->completionTokens,
                latencyMs:        $latencyMs,
            );
        } catch (\Exception $e) {
            Log::error('AIClient::chat failed', [
                'model' => $model,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function embed(string $text, string $model = null): array
    {
        $model ??= config('openai.embedding_model', 'text-embedding-3-small');

        $response = OpenAI::embeddings()->create([
            'model' => $model,
            'input' => $text,
        ]);

        return $response->embeddings[0]->embedding;
    }

    public function isConfigured(): bool
    {
        return !empty(config('openai.api_key'));
    }
}
