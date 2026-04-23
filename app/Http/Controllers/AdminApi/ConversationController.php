<?php

namespace App\Http\Controllers\AdminApi;

use App\Domains\Bot\Models\Bot;
use App\Domains\Conversation\Models\Conversation;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Conversation::with(['bot:id,name,uuid', 'site:id,url,name'])
            ->whereHas('bot', fn($q) => $q->where('user_id', auth()->id()))
            ->when($request->site_id, fn($q) => $q->where('site_id', $request->site_id))
            ->withCount('messages')
            ->latest();

        if ($request->filled('bot_id')) {
            $botId = $this->resolveBotId((string) $request->input('bot_id'));
            if ($botId) {
                $query->where('bot_id', $botId);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        return response()->json($query->paginate(50));
    }

    public function show(Conversation $conversation): JsonResponse
    {
        $this->authorizeConversation($conversation);

        return response()->json([
            'data' => $conversation->load(['bot:id,name,uuid', 'site:id,url,name', 'messages', 'lead']),
        ]);
    }

    public function messages(Conversation $conversation): JsonResponse
    {
        $this->authorizeConversation($conversation);

        return response()->json([
            'data' => $conversation->messages()->orderBy('created_at')->get(),
        ]);
    }

    public function destroy(Conversation $conversation): JsonResponse
    {
        $this->authorizeConversation($conversation);

        $conversation->delete();

        return response()->json(['message' => 'Conversation supprimee.']);
    }

    private function authorizeConversation(Conversation $conversation): void
    {
        $bot = $conversation->bot;
        if ($bot && $bot->user_id !== null && $bot->user_id !== auth()->id()) {
            abort(403, 'Accès non autorisé.');
        }
    }

    private function resolveBotId(string $rawBotId): ?int
    {
        $rawBotId = trim($rawBotId);
        if ($rawBotId === '') {
            return null;
        }

        if (ctype_digit($rawBotId)) {
            return (int) $rawBotId;
        }

        return Bot::query()->where('uuid', $rawBotId)->value('id');
    }
}
