<?php

namespace App\Core\Orchestration;

use App\Domains\Conversation\Models\Conversation;
use App\Domains\Rule\Models\Rule;
use Illuminate\Support\Collection;

/**
 * RuleEngine — Moteur de règles métier
 *
 * Responsabilités :
 * - Charger les règles applicables à une conversation/intention
 * - Évaluer les conditions
 * - Valider les réponses IA contre les règles
 */
class RuleEngine
{
    /**
     * Résoudre les règles actives applicables à la conversation.
     *
     * @return Rule[]
     */
    public function resolve(Conversation $conversation, object $intent): array
    {
        $context = $this->buildContext($conversation, $intent);

        return Rule::query()
            ->where('bot_id', $conversation->bot_id)
            ->where('is_active', true)
            ->with(['ruleConditions', 'ruleActions'])
            ->orderByDesc('priority')
            ->get()
            ->filter(fn(Rule $rule) => $this->matchesConditions($rule, $context))
            ->values()
            ->all();
    }

    /**
     * Valider une réponse IA contre les règles actives.
     * Peut modifier ou filtrer la réponse.
     */
    public function validateResponse(string $content, array $rules): string
    {
        foreach ($rules as $rule) {
            foreach ($rule->ruleActions as $action) {
                if ($action->type === 'block_topic') {
                    $forbidden = $action->config['keyword'] ?? null;
                    if ($forbidden && str_contains(mb_strtolower($content), mb_strtolower($forbidden))) {
                        return $action->config['fallback_message']
                            ?? "Je ne peux pas répondre à cette question.";
                    }
                }
            }
        }

        return $content;
    }

    protected function buildContext(Conversation $conversation, object $intent): array
    {
        return [
            'intent'        => $intent->name ?? null,
            'state'         => $conversation->context['state'] ?? 'greeting',
            'page_url'      => $conversation->origin_url,
            'language'      => $conversation->language,
            'message_count' => $conversation->messages()->count(),
        ];
    }

    protected function matchesConditions(Rule $rule, array $context): bool
    {
        $conditions = $rule->ruleConditions;

        if ($conditions->isEmpty()) {
            return true; // règle globale sans condition
        }

        $result = null;

        foreach ($conditions as $condition) {
            $matches = $condition->evaluate($context);

            if ($result === null) {
                $result = $matches;
            } elseif ($condition->logical_op === 'AND') {
                $result = $result && $matches;
            } else {
                $result = $result || $matches;
            }
        }

        return (bool) $result;
    }
}
