<?php

namespace App\Http\Controllers\AdminApi;

use App\Domains\Bot\Models\Bot;
use App\Domains\Bot\Models\BotSetting;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BotController extends Controller
{
    public function index(): JsonResponse
    {
        $bots = Bot::where('user_id', auth()->id())
            ->with('setting')
            ->withCount(['conversations', 'knowledgeSources', 'leads'])
            ->get();

        return response()->json(['data' => $bots]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'                        => 'required|string|max:255',
            'description'                 => 'nullable|string',
            'tone'                        => 'nullable|string|max:100',
            'welcome_message'             => 'nullable|string',
            'fallback_message'            => 'nullable|string',
            'setting.system_prompt'       => 'nullable|string',
            'setting.ai_model'            => 'nullable|string',
            'setting.temperature'         => 'nullable|numeric|min:0|max:2',
            'setting.max_tokens'          => 'nullable|integer|min:100|max:8000',
            'setting.language'            => 'nullable|string|max:10',
            'setting.allow_lead_capture'  => 'nullable|boolean',
            'setting.allow_human_handoff' => 'nullable|boolean',
            'setting.retrieval_top_k'     => 'nullable|integer|min:1|max:20',
        ]);

        $bot = Bot::create([
            'user_id'          => auth()->id(),
            'name'             => $data['name'],
            'slug'             => Str::slug($data['name']) . '-' . Str::random(4),
            'description'      => $data['description'] ?? null,
            'tone'             => $data['tone'] ?? 'professionnel',
            'welcome_message'  => $data['welcome_message'] ?? null,
            'fallback_message' => $data['fallback_message'] ?? null,
            'is_active'        => true,
        ]);

        BotSetting::create(array_merge(
            ['bot_id' => $bot->id],
            $request->input('setting', [])
        ));

        return response()->json(['data' => $bot->load('setting')], 201);
    }

    public function show(Bot $bot): JsonResponse
    {
        $this->authorizeBot($bot);

        return response()->json([
            'data' => $bot->load(['setting', 'sites', 'knowledgeSources']),
        ]);
    }

    public function update(Request $request, Bot $bot): JsonResponse
    {
        $this->authorizeBot($bot);

        $data = $request->validate([
            'name'                        => 'sometimes|string|max:255',
            'description'                 => 'nullable|string',
            'tone'                        => 'nullable|string|max:100',
            'welcome_message'             => 'nullable|string',
            'fallback_message'            => 'nullable|string',
            'setting.system_prompt'       => 'nullable|string',
            'setting.ai_model'            => 'nullable|string',
            'setting.temperature'         => 'nullable|numeric|min:0|max:2',
            'setting.max_tokens'          => 'nullable|integer|min:100|max:8000',
            'setting.language'            => 'nullable|string|max:10',
            'setting.allow_lead_capture'  => 'nullable|boolean',
            'setting.allow_human_handoff' => 'nullable|boolean',
            'setting.retrieval_top_k'     => 'nullable|integer|min:1|max:20',
        ]);

        $bot->fill(array_filter([
            'name'             => $data['name'] ?? null,
            'tone'             => $data['tone'] ?? null,
            'welcome_message'  => $data['welcome_message'] ?? null,
            'fallback_message' => $data['fallback_message'] ?? null,
            'description'      => $data['description'] ?? null,
        ], fn($v) => !is_null($v)))->save();

        if ($request->has('setting')) {
            $bot->setting()->updateOrCreate(
                ['bot_id' => $bot->id],
                $request->input('setting')
            );
        }

        return response()->json(['data' => $bot->fresh('setting')]);
    }

    public function destroy(Bot $bot): JsonResponse
    {
        $this->authorizeBot($bot);

        $bot->delete();

        return response()->json(['message' => 'Bot supprimé.']);
    }

    public function activate(Bot $bot): JsonResponse
    {
        $this->authorizeBot($bot);

        $bot->update(['is_active' => true]);

        return response()->json(['data' => $bot]);
    }

    public function deactivate(Bot $bot): JsonResponse
    {
        $this->authorizeBot($bot);

        $bot->update(['is_active' => false]);

        return response()->json(['data' => $bot]);
    }

    public function stats(Bot $bot): JsonResponse
    {
        $this->authorizeBot($bot);

        return response()->json([
            'data' => [
                'conversations_total' => $bot->conversations()->count(),
                'conversations_today' => $bot->conversations()->whereDate('created_at', today())->count(),
                'messages_total'      => $bot->conversations()->withCount('messages')->get()->sum('messages_count'),
                'leads_total'         => $bot->leads()->count(),
                'knowledge_sources'   => $bot->knowledgeSources()->count(),
            ],
        ]);
    }

    private function authorizeBot(Bot $bot): void
    {
        if ($bot->user_id !== null && $bot->user_id !== auth()->id()) {
            abort(403, 'Accès non autorisé.');
        }
    }
}
