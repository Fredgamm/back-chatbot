<?php

namespace App\Http\Controllers\PublicApi;

use App\Domains\Bot\Models\Bot;
use App\Domains\Bot\Models\BotSetting;
use App\Domains\Conversation\Models\Conversation;
use App\Domains\Conversation\Models\Message;
use App\Domains\Support\Models\SupportTicket;
use App\Http\Controllers\Controller;
use App\Mail\NewSupportTicketMail;
use App\Mail\SupportTicketConfirmationMail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SupportController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'bot_uuid'        => 'required|string',
            'conversation_id' => 'nullable|string',
            'name'            => 'required|string|max:100',
            'email'           => 'required|email|max:150',
            'message'         => 'required|string|max:5000',
            'attachments'     => 'nullable|array|max:5',
            'attachments.*'   => 'file|max:5120|mimes:jpg,jpeg,png,gif,pdf,doc,docx,txt,zip',
        ]);

        $bot = Bot::where('uuid', $data['bot_uuid'])->firstOrFail();

        $conversationId  = null;
        $lastUserMessage = '';

        if (!empty($data['conversation_id'])) {
            $conv = Conversation::where('uuid', $data['conversation_id'])
                ->orWhere('id', $data['conversation_id'])
                ->first();
            if ($conv) {
                $conversationId = $conv->id;
                $lastMsg = Message::where('conversation_id', $conv->id)
                    ->where('role', 'user')
                    ->orderByDesc('created_at')
                    ->value('content');
                $lastUserMessage = $lastMsg ?? '';
            }
        }

        // Traitement des pièces jointes
        $attachments = [];
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('support-tickets/' . now()->format('Y/m'), 'local');
                $attachments[] = [
                    'name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ];
            }
        }

        $ticket = SupportTicket::create([
            'uuid'            => Str::uuid(),
            'ticket_number'   => SupportTicket::generateTicketNumber(),
            'bot_id'          => $bot->id,
            'site_id'         => $bot->sites()->first()?->id,
            'conversation_id' => $conversationId,
            'name'            => $data['name'],
            'email'           => $data['email'],
            'message'         => $data['message'],
            'attachments'     => $attachments ?: null,
            'status'          => SupportTicket::STATUS_OPEN,
        ]);

        // Email admin + confirmation visiteur
        $this->notifyAdmin($bot, $ticket, $lastUserMessage);
        $this->confirmVisitor($ticket, $lastUserMessage);

        return response()->json([
            'data'    => ['ticket_number' => $ticket->ticket_number],
            'message' => 'Votre demande a été envoyée. Nous vous répondrons par email.',
        ], 201);
    }

    private function notifyAdmin(Bot $bot, SupportTicket $ticket, string $lastUserMessage): void
    {
        $setting     = BotSetting::where('bot_id', $bot->id)->first();
        $adminEmails = $this->resolveAdminEmails($bot, $setting);

        if (empty($adminEmails)) {
            Log::warning('SupportController: no admin email configured', ['bot_id' => $bot->id]);
            return;
        }

        try {
            Mail::to($adminEmails)->send(new NewSupportTicketMail($ticket, $lastUserMessage));
            $ticket->update(['notified_at' => now()]);
        } catch (\Exception $e) {
            Log::error('SupportController: admin email failed', [
                'ticket_id' => $ticket->id,
                'error'     => $e->getMessage(),
            ]);
        }
    }

    private function confirmVisitor(SupportTicket $ticket, string $lastUserMessage): void
    {
        try {
            Mail::to($ticket->email)->send(new SupportTicketConfirmationMail($ticket, $lastUserMessage));
        } catch (\Exception $e) {
            Log::error('SupportController: visitor confirmation email failed', [
                'ticket_id' => $ticket->id,
                'error'     => $e->getMessage(),
            ]);
        }
    }

    private function resolveAdminEmails(Bot $bot, ?BotSetting $setting): array
    {
        // Priorité 1 : email configuré dans les réglages du bot
        if ($setting && !empty($setting->support_email)) {
            return array_filter(array_map('trim', explode(',', $setting->support_email)));
        }

        // Priorité 2 : adresse expéditeur par défaut de l'application
        $adminEmail = config('mail.from.address');
        return $adminEmail ? [$adminEmail] : [];
    }
}
