<?php

namespace Database\Factories;

use App\Enums\MessageStatus;
use App\Models\DailyGospel;
use App\Models\Friend;
use App\Models\Message;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Message>
 */
class MessageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'friend_id' => Friend::factory(),
            'daily_gospel_id' => DailyGospel::factory(),
            'body' => '✝️ *Evangelio del día*',
            'status' => MessageStatus::Sent,
            'provider' => 'log',
            'provider_message_id' => 'log-'.fake()->uuid(),
            'error' => null,
            'sent_at' => now(),
        ];
    }
}
