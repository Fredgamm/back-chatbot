<?php

namespace App\Http\Controllers\PublicApi;

use App\Domains\Bot\Models\Bot;
use App\Domains\Conversation\Models\Conversation;
use App\Events\ConversationStarted;
use App\Http\Controllers\Controller;
use App\Http\Requests\StartConversationRequest;
use App\Http\Resources\ConversationResource;
use Illuminate\Http\JsonResponse;

class ConversationController extends Controller
{
    public function start(StartConversationRequest $request): JsonResponse
    {
        $bot  = Bot::where('uuid', $request->validated('bot_uuid'))->active()->firstOrFail();
        $site = $bot->sites()->where('uuid', $request->validated('site_uuid'))->firstOrFail();

        $conversation = Conversation::create([
            'bot_id'             => $bot->id,
            'site_id'            => $site->id,
            'visitor_id'         => $request->validated('visitor_id'),
            'status'             => 'active',
            'origin_url'         => $request->validated('origin_url'),
            'origin_page_title'  => $request->validated('origin_page_title'),
            'language'           => $request->validated('language', 'fr'),
            'started_at'         => now(),
        ]);

        event(new ConversationStarted($conversation));

        return response()->json([
            'data' => new ConversationResource($conversation),
        ], 201);
    }

    public function show(string $uuid): JsonResponse
    {
        $conversation = Conversation::where('uuid', $uuid)->firstOrFail();

        return response()->json([
            'data' => new ConversationResource($conversation),
        ]);
    }

    public function close(string $uuid): JsonResponse
    {
        $conversation = Conversation::where('uuid', $uuid)->active()->firstOrFail();
        $conversation->update(['status' => 'closed', 'ended_at' => now()]);

        return response()->json(['message' => 'Conversation fermée.']);
    }
}
