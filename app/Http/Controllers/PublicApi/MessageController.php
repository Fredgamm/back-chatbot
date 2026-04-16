<?php

namespace App\Http\Controllers\PublicApi;

use App\Core\Orchestration\MessageOrchestrator;
use App\Domains\Conversation\Models\Conversation;
use App\Events\MessageReceived;
use App\Http\Controllers\Controller;
use App\Http\Requests\SendMessageRequest;
use App\Http\Resources\MessageResource;
use Illuminate\Http\JsonResponse;

class MessageController extends Controller
{
    public function __construct(
        protected MessageOrchestrator $orchestrator,
    ) {}

    public function send(SendMessageRequest $request, string $uuid): JsonResponse
    {
        $conversation = Conversation::where('uuid', $uuid)
            ->active()
            ->firstOrFail();

        event(new MessageReceived($conversation, $request->validated('content')));

        $response = $this->orchestrator->handle(
            conversation: $conversation,
            userContent: $request->validated('content'),
        );

        return response()->json([
            'data' => new MessageResource($response),
        ]);
    }

    public function history(string $uuid): JsonResponse
    {
        $conversation = Conversation::where('uuid', $uuid)->firstOrFail();

        return response()->json([
            'data' => MessageResource::collection(
                $conversation->messages()->get()
            ),
        ]);
    }
}
