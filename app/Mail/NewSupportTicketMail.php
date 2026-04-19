<?php

namespace App\Mail;

use App\Domains\Support\Models\SupportTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewSupportTicketMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly SupportTicket $ticket,
        public readonly string $lastUserMessage = '',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[' . $this->ticket->ticket_number . '] Nouvelle demande de support — ' . $this->ticket->name,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.support.new-ticket',
            with: [
                'ticket'  => $this->ticket,
                'history' => $this->lastUserMessage,
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
