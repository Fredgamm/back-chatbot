<?php

namespace App\Core\Memory;

use App\Domains\Conversation\Models\Conversation;
use App\Domains\Message\Models\Message;

/**
 * ConversationMemory — Gestionnaire de mémoire conversationnelle
 *
 * Types de mémoire gérés :
 * - Courte  : derniers N messages bruts
 * - Résumée : synthèse compressée de l'historique
 * - Métier  : données capturées sur le visiteur (nom, email, besoin...)
 * - Session : page, source, état du parcours
 */
class ConversationMemory
{
    const SHORT_MEMORY_LIMIT = 10;

    public function getShortMemory(Conversation $conversation): array
    {
        return $conversation->messages()
            ->whereIn('role', [Message::ROLE_USER, Message::ROLE_ASSISTANT])
            ->latest()
            ->limit(self::SHORT_MEMORY_LIMIT)
            ->get()
            ->reverse()
            ->map(fn(Message $m) => [
                'role'    => $m->role,
                'content' => $m->content,
            ])
            ->values()
            ->all();
    }

    public function getBusinessMemory(Conversation $conversation): array
    {
        return $conversation->context['business'] ?? [];
    }

    public function updateBusinessMemory(Conversation $conversation, array $data): void
    {
        $context = $conversation->context ?? [];
        $context['business'] = array_merge($context['business'] ?? [], $data);
        $conversation->update(['context' => $context]);
    }

    public function getSessionMemory(Conversation $conversation): array
    {
        return [
            'origin_url'        => $conversation->origin_url,
            'origin_page_title' => $conversation->origin_page_title,
            'language'          => $conversation->language,
            'status'            => $conversation->status,
        ];
    }
}
