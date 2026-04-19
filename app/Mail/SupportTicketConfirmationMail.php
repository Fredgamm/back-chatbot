<?php

namespace App\Mail;

use App\Domains\Support\Models\SupportTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SupportTicketConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly SupportTicket $ticket,
        public readonly string $lastUserMessage = '',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[' . $this->ticket->ticket_number . '] Votre demande a bien été reçue',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.support.confirmation',
            with: [
                'ticket'          => $this->ticket,
                'lastUserMessage' => $this->lastUserMessage,
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
