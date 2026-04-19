<x-mail::message>
# Nouvelle demande de support — {{ $ticket->ticket_number }}

**Date :** {{ $ticket->created_at->format('d/m/Y à H:i') }}

---

## Informations du visiteur

- **Nom :** {{ $ticket->name }}
- **Email :** {{ $ticket->email }}

## Message

{{ $ticket->message }}

@if(!empty($ticket->attachments))
## Pièces jointes
@foreach($ticket->attachments as $file)
- {{ $file['name'] }} ({{ number_format(($file['size'] ?? 0) / 1024, 1) }} Ko)
@endforeach
@endif

---

@if(!empty($history))
## Dernier message du visiteur

{{ $history }}

@endif

Merci,
{{ config('app.name') }}
</x-mail::message>
