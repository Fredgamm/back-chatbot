<?php

namespace App\Http\Controllers\AdminApi;

use App\Domains\Bot\Models\Bot;
use App\Domains\Lead\Models\Lead;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeadController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Lead::with(['bot:id,name,uuid', 'conversation:id,uuid'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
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

    public function show(Lead $lead): JsonResponse
    {
        return response()->json([
            'data' => $lead->load(['bot:id,name', 'conversation.messages']),
        ]);
    }

    public function update(Request $request, Lead $lead): JsonResponse
    {
        $data = $request->validate([
            'name'   => 'nullable|string|max:255',
            'email'  => 'nullable|email',
            'phone'  => 'nullable|string|max:30',
            'meta'   => 'nullable|array',
        ]);

        $lead->update(array_filter($data, fn($v) => !is_null($v)));

        return response()->json(['data' => $lead->fresh()]);
    }

    public function updateStatus(Request $request, Lead $lead): JsonResponse
    {
        $data = $request->validate([
            'status' => 'required|in:new,contacted,qualified,converted,lost',
            'note'   => 'nullable|string',
        ]);

        $lead->update(['status' => $data['status']]);

        return response()->json(['data' => $lead->fresh()]);
    }

    public function destroy(Lead $lead): JsonResponse
    {
        $lead->delete();

        return response()->json(['message' => 'Lead supprime.']);
    }

    public function export(Request $request, Lead $lead): JsonResponse
    {
        return response()->json(['data' => $lead->load('conversation')]);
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
