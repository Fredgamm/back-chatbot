<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StartConversationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'bot_uuid'          => ['required', 'uuid'],
            'site_uuid'         => ['required', 'uuid'],
            'visitor_id'        => ['nullable', 'string', 'max:255'],
            'origin_url'        => ['nullable', 'url', 'max:2048'],
            'origin_page_title' => ['nullable', 'string', 'max:500'],
            'language'          => ['nullable', 'string', 'in:fr,en,es,de,it,pt'],
        ];
    }
}
