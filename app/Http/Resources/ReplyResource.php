<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReplyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'friend' => new FriendResource($this->whenLoaded('friend')),
            'message' => $this->whenLoaded('message', fn () => [
                'id' => $this->message->id,
                'gospel_date' => $this->message->dailyGospel?->date?->toDateString(),
            ]),
            'phone' => $this->phone,
            'body' => $this->body,
            'received_at' => $this->received_at?->toIso8601String(),
        ];
    }
}
