<?php

namespace App\Http\Resources;

use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Message */
class ChatMessageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'content' => $this->content,
            'author' => $this->user?->name,
            'is_mine' => $this->user_id !== null && $this->user_id === $request->user()?->getAuthIdentifier(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
