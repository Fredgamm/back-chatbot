<?php

namespace App\Http\Controllers\AdminApi;

use App\Domains\Conversation\Models\Message;
use App\Domains\Support\Models\SupportTicket;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupportTicketController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = SupportTicket::with(['bot:id,name,uuid', 'site:id,name'])
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('bot_id')) {
            $query->whereHas('bot', fn($q) => $q->where('uuid', $request->input('bot_id')));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('ticket_number', 'ilike', "%{$search}%")
                  ->orWhere('name', 'ilike', "%{$search}%")
                  ->orWhere('email', 'ilike', "%{$search}%");
            });
        }

        $tickets = $query->paginate($request->integer('per_page', 20));

        return response()->json($tickets);
    }

    public function show(SupportTicket $supportTicket): JsonResponse
    {
        $supportTicket->load(['bot:id,name,uuid', 'site:id,name', 'conversation']);

        $history = [];
        if ($supportTicket->conversation_id) {
            $history = Message::where('conversation_id', $supportTicket->conversation_id)
                ->orderBy('created_at')
                ->get(['role', 'content', 'created_at'])
                ->toArray();
        }

        return response()->json([
            'data'    => $supportTicket,
            'history' => $history,
        ]);
    }

    public function update(Request $request, SupportTicket $supportTicket): JsonResponse
    {
        $data = $request->validate([
            'status'      => 'sometimes|in:open,in_progress,resolved,closed',
            'admin_notes' => 'sometimes|nullable|string|max:5000',
        ]);

        if (isset($data['status']) && $data['status'] === SupportTicket::STATUS_RESOLVED && !$supportTicket->resolved_at) {
            $data['resolved_at'] = now();
        }

        $supportTicket->update($data);

        return response()->json(['data' => $supportTicket, 'message' => 'Ticket mis à jour.']);
    }

    public function destroy(SupportTicket $supportTicket): JsonResponse
    {
        $supportTicket->delete();
        return response()->json(['message' => 'Ticket supprimé.']);
    }

    public function stats(Request $request): JsonResponse
    {
        $botUuid = $request->input('bot_id');

        $query = SupportTicket::query();
        if ($botUuid) {
            $query->whereHas('bot', fn($q) => $q->where('uuid', $botUuid));
        }

        return response()->json([
            'data' => [
                'open'        => (clone $query)->where('status', 'open')->count(),
                'in_progress' => (clone $query)->where('status', 'in_progress')->count(),
                'resolved'    => (clone $query)->where('status', 'resolved')->count(),
                'closed'      => (clone $query)->where('status', 'closed')->count(),
                'total'       => $query->count(),
            ],
        ]);
    }
}
