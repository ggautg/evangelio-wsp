<?php

namespace Database\Factories;

use App\Models\Friend;
use App\Models\Reply;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reply>
 */
class ReplyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'friend_id' => Friend::factory(),
            'message_id' => null,
            'phone' => fake()->numerify('549##########'),
            'body' => fake()->sentence(),
            'provider_message_id' => fake()->uuid(),
            'received_at' => now(),
            'raw' => null,
        ];
    }
}
