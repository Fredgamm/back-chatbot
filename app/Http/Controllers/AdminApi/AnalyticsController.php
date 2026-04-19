<?php

namespace App\Http\Controllers\AdminApi;

use App\Domains\Bot\Models\Bot;
use App\Domains\Conversation\Models\Conversation;
use App\Domains\Lead\Models\Lead;
use App\Domains\Message\Models\Message;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    public function overview(Request $request): JsonResponse
    {
        $botId = $this->resolveRequestedBotId($request);

        return response()->json([
            'data' => [
                'conversations_total' => Conversation::when($botId, fn($q) => $q->where('bot_id', $botId))->count(),
                'conversations_today' => Conversation::when($botId, fn($q) => $q->where('bot_id', $botId))->whereDate('created_at', today())->count(),
                'messages_total'      => Message::whereHas('conversation', fn($q) => $q->when($botId, fn($q2) => $q2->where('bot_id', $botId)))->count(),
                'leads_total'         => Lead::when($botId, fn($q) => $q->where('bot_id', $botId))->count(),
                'leads_new'           => Lead::when($botId, fn($q) => $q->where('bot_id', $botId))->where('status', 'new')->count(),
            ],
        ]);
    }

    public function conversations(Request $request): JsonResponse
    {
        $botId = $this->resolveRequestedBotId($request);

        $data = Conversation::selectRaw('DATE(created_at) as date, COUNT(*) as total')
            ->when($botId, fn($q) => $q->where('bot_id', $botId))
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return response()->json(['data' => $data]);
    }

    public function messages(Request $request): JsonResponse
    {
        $botId = $this->resolveRequestedBotId($request);

        $data = Message::selectRaw('DATE(created_at) as date, role, COUNT(*) as total')
            ->whereHas('conversation', fn($q) => $q->when($botId, fn($q2) => $q2->where('bot_id', $botId)))
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('date', 'role')
            ->orderBy('date')
            ->get();

        return response()->json(['data' => $data]);
    }

    public function leads(Request $request): JsonResponse
    {
        $botId = $this->resolveRequestedBotId($request);

        $data = Lead::selectRaw('status, COUNT(*) as total')
            ->when($botId, fn($q) => $q->where('bot_id', $botId))
            ->groupBy('status')
            ->get();

        return response()->json(['data' => $data]);
    }

    public function aiUsage(Request $request): JsonResponse
    {
        $botId = $this->resolveRequestedBotId($request);

        $data = Message::selectRaw('SUM(prompt_tokens) as prompt_tokens, SUM(completion_tokens) as completion_tokens, AVG(latency_ms) as avg_latency_ms')
            ->whereHas('conversation', fn($q) => $q->when($botId, fn($q2) => $q2->where('bot_id', $botId)))
            ->where('role', 'assistant')
            ->where('created_at', '>=', now()->subDays(30))
            ->first();

        return response()->json(['data' => $data]);
    }

    public function retrieval(Request $request): JsonResponse
    {
        return response()->json(['data' => []]);
    }

    public function intents(Request $request): JsonResponse
    {
        $botId = $this->resolveRequestedBotId($request);

        $data = Message::selectRaw('intent_detected, COUNT(*) as total')
            ->whereHas('conversation', fn($q) => $q->when($botId, fn($q2) => $q2->where('bot_id', $botId)))
            ->whereNotNull('intent_detected')
            ->groupBy('intent_detected')
            ->orderByDesc('total')
            ->get();

        return response()->json(['data' => $data]);
    }

    private function resolveRequestedBotId(Request $request): ?int
    {
        if (!$request->filled('bot_id')) {
            return null;
        }

        $rawBotId = trim((string) $request->input('bot_id'));
        if ($rawBotId === '') {
            return null;
        }

        if (ctype_digit($rawBotId)) {
            return (int) $rawBotId;
        }

        return Bot::query()->where('uuid', $rawBotId)->value('id');
    }
}
