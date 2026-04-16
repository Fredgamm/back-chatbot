<?php

namespace App\Core\Orchestration;

use App\Domains\Bot\Models\Bot;
use App\Domains\Conversation\Models\Conversation;
use App\Domains\Intent\Models\Intent;
use App\Domains\Intent\Models\IntentPattern;

/**
 * IntentDetector — Détecteur d'intention
 *
 * Stratégie actuelle : matching par mots-clés (phase MVP)
 * Stratégie future   : classifieur par embedding vectoriel
 */
class IntentDetector
{
    public function detect(string $userContent, object $context): object
    {
        $botId   = $context->bot->id;
        $content = mb_strtolower(trim($userContent));

        // Charger toutes les intentions actives avec leurs patterns
        $intents = Intent::query()
            ->where('bot_id', $botId)
            ->where('is_active', true)
            ->with(['patterns' => fn($q) => $q->where('is_active', true)->where('type', 'keyword')])
            ->orderByDesc('priority')
            ->get();

        foreach ($intents as $intent) {
            foreach ($intent->patterns as $pattern) {
                if ($this->matchesKeyword($content, $pattern->pattern)) {
                    return (object) [
                        'name'       => $intent->name,
                        'label'      => $intent->label,
                        'intent_id'  => $intent->id,
                        'confidence' => 0.85,
                        'method'     => 'keyword',
                    ];
                }
            }
        }

        // Intention par défaut
        return (object) [
            'name'       => 'info_request',
            'label'      => 'Demande d\'information',
            'intent_id'  => null,
            'confidence' => 0.5,
            'method'     => 'default',
        ];
    }

    protected function matchesKeyword(string $content, string $pattern): bool
    {
        // Support des patterns multi-mots séparés par |
        $keywords = array_map('trim', explode('|', $pattern));

        foreach ($keywords as $keyword) {
            if (str_contains($content, mb_strtolower($keyword))) {
                return true;
            }
        }

        return false;
    }
}
