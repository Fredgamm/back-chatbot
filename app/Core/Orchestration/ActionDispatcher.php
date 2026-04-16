<?php

namespace App\Core\Orchestration;

use App\Domains\Action\Models\ActionExecution;
use App\Domains\Conversation\Models\Conversation;
use App\Events\LeadCaptured;
use Illuminate\Support\Facades\Log;

/**
 * ActionDispatcher — Déclencheur d'actions post-réponse
 *
 * Analyse l'intention et la réponse pour déclencher
 * les actions configurées (capture lead, webhook, CTA...)
 */
class ActionDispatcher
{
    public function dispatch(object $intent, string $responseContent, Conversation $conversation): void
    {
        // Charger les stratégies associées à l'intention
        if (!$intent->intent_id) {
            return;
        }

        $strategies = \App\Domains\Intent\Models\IntentStrategy::query()
            ->where('intent_id', $intent->intent_id)
            ->orderByDesc('priority')
            ->get();

        foreach ($strategies as $strategy) {
            $this->executeStrategy($strategy, $conversation);
        }
    }

    protected function executeStrategy(
        \App\Domains\Intent\Models\IntentStrategy $strategy,
        Conversation $conversation,
    ): void {
        if (!$strategy->action_type) {
            return;
        }

        $execution = ActionExecution::create([
            'conversation_id' => $conversation->id,
            'action_type'     => $strategy->action_type,
            'status'          => 'pending',
            'payload'         => $strategy->action_config,
            'executed_at'     => now(),
        ]);

        try {
            match ($strategy->action_type) {
                'capture_lead'    => $this->captureLead($conversation, $execution),
                'trigger_webhook' => $this->triggerWebhook($strategy->action_config, $execution),
                default           => null,
            };

            $execution->update(['status' => 'success']);
        } catch (\Throwable $e) {
            $execution->update(['status' => 'failed']);
            $execution->results()->create([
                'status'      => 'failed',
                'error'       => $e->getMessage(),
                'recorded_at' => now(),
            ]);
            Log::warning('ActionDispatcher: action failed', [
                'type'  => $strategy->action_type,
                'error' => $e->getMessage(),
            ]);
        }
    }

    protected function captureLead(Conversation $conversation, ActionExecution $execution): void
    {
        if ($conversation->lead()->exists()) {
            return;
        }

        $lead = $conversation->lead()->create([
            'bot_id'  => $conversation->bot_id,
            'site_id' => $conversation->site_id,
            'status'  => 'new',
            'source'  => 'chatbot',
        ]);

        event(new LeadCaptured($lead, $conversation));
    }

    protected function triggerWebhook(array $config, ActionExecution $execution): void
    {
        // Déléguer à un Job pour ne pas bloquer
        \App\Jobs\TriggerWebhookJob::dispatch($config, $execution->id)
            ->onQueue('default');
    }
}
