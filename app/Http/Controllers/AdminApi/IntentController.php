<?php

namespace App\Http\Controllers\AdminApi;

use App\Domains\Bot\Models\Bot;
use App\Domains\Intent\Models\Intent;
use App\Domains\Intent\Models\IntentPattern;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IntentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Intent::with('patterns');
        if ($request->filled('bot_id')) {
            $bot = Bot::where('uuid', $request->bot_id)->orWhere('id', $request->bot_id)->first();
            if ($bot) {
                $query->where('bot_id', $bot->id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }
        $intents = $query->get();

        return response()->json(['data' => $intents]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'bot_id'      => 'required|string',
            'name'        => 'required|string|max:100',
            'description' => 'nullable|string',
            'patterns'    => 'nullable|array',
            'patterns.*'  => 'string',
        ]);

        $bot = Bot::where('uuid', $data['bot_id'])->orWhere('id', $data['bot_id'])->firstOrFail();

        $intent = Intent::create([
            'bot_id'      => $bot->id,
            'name'        => $data['name'],
            'description' => $data['description'] ?? null,
            'is_active'   => true,
        ]);

        foreach ($data['patterns'] ?? [] as $keyword) {
            IntentPattern::create(['intent_id' => $intent->id, 'pattern' => $keyword, 'type' => 'keyword']);
        }

        return response()->json(['data' => $intent->load('patterns')], 201);
    }

    public function show(Intent $intent): JsonResponse
    {
        return response()->json(['data' => $intent->load('patterns')]);
    }

    public function update(Request $request, Intent $intent): JsonResponse
    {
        $data = $request->validate([
            'name'        => 'sometimes|string|max:100',
            'description' => 'nullable|string',
            'is_active'   => 'nullable|boolean',
            'patterns'    => 'nullable|array',
            'patterns.*'  => 'string',
        ]);

        $intent->update(array_filter([
            'name'        => $data['name'] ?? null,
            'description' => $data['description'] ?? null,
            'is_active'   => $data['is_active'] ?? null,
        ], fn($v) => !is_null($v)));

        if (isset($data['patterns'])) {
            $intent->patterns()->delete();
            foreach ($data['patterns'] as $kw) {
                IntentPattern::create(['intent_id' => $intent->id, 'pattern' => $kw, 'type' => 'keyword']);
            }
        }

        return response()->json(['data' => $intent->fresh('patterns')]);
    }

    public function destroy(Intent $intent): JsonResponse
    {
        $intent->delete();

        return response()->json(['message' => 'Intention supprimée.']);
    }
}
