<x-mail::message>
# Votre demande a bien été reçue

Bonjour **{{ $ticket->name }}**,

Nous avons bien reçu votre demande de support. Notre équipe vous répondra dans les plus brefs délais à cette adresse email.

---

**Numéro de ticket :** {{ $ticket->ticket_number }}
**Date :** {{ $ticket->created_at->format('d/m/Y à H:i') }}

## Votre message

{{ $lastUserMessage ?: $ticket->message }}

---

*Conservez ce numéro de ticket pour tout suivi de votre demande.*

Merci,
{{ config('app.name') }}
</x-mail::message>
