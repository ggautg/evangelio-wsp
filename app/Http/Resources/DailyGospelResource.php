<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DailyGospelResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $date = $this->date->copy()->locale(config('app.locale'));

        return [
            'id' => $this->id,
            'date' => $this->date->toDateString(),
            'date_label' => $date->translatedFormat('l, j \d\e F \d\e Y'),
            'liturgical_title' => $this->liturgical_title,
            'reference' => $this->reference,
            'gospel_text' => $this->gospel_text,
            'source' => $this->source,
            'fetched_at' => $this->fetched_at?->toIso8601String(),
        ];
    }
}
