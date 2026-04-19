<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid'             => $this->uuid,
            'role'             => $this->role,
            'content'          => $this->content,
            'status'           => $this->status,
            'intent_detected'  => $this->intent_detected,
            'meta'             => $this->meta,
            'created_at'       => $this->created_at->toISOString(),
        ];
    }
}
