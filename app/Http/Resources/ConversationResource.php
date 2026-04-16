<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConversationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid'               => $this->uuid,
            'status'             => $this->status,
            'language'           => $this->language,
            'origin_url'         => $this->origin_url,
            'origin_page_title'  => $this->origin_page_title,
            'bot'                => [
                'uuid'            => $this->bot->uuid,
                'name'            => $this->bot->name,
                'welcome_message' => $this->bot->welcome_message,
            ],
            'started_at'         => $this->started_at?->toISOString(),
            'created_at'         => $this->created_at->toISOString(),
        ];
    }
}
