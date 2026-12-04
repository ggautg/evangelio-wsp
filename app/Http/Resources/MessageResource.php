<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MessageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'friend' => new FriendResource($this->whenLoaded('friend')),
            'gospel_date' => $this->whenLoaded('dailyGospel', fn () => $this->dailyGospel->date->toDateString()),
            'body' => $this->body,
            'status' => $this->status->value,
            'status_label' => match ($this->status->value) {
                'sent' => 'Enviado',
                'failed' => 'Falló',
                default => 'Pendiente',
            },
            'provider' => $this->provider,
            'provider_message_id' => $this->provider_message_id,
            'error' => $this->error,
            'sent_at' => $this->sent_at?->toIso8601String(),
        ];
    }
}
