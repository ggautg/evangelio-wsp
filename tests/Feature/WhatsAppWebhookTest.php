<?php

namespace Tests\Feature;

use App\Models\Friend;
use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatsAppWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_stores_a_reply_from_a_known_friend(): void
    {
        $friend = Friend::factory()->create(['phone' => '5491122334455']);
        $message = Message::factory()->for($friend)->create();

        $response = $this->withHeader('X-Webhook-Token', 'test-webhook-token')
            ->postJson('/api/webhooks/whatsapp', [
                'phone' => '5491122334455',
                'name' => $friend->name,
                'text' => 'Gracias, amén.',
                'message_id' => 'wamid.123',
                'timestamp' => now()->timestamp,
            ]);

        $response->assertOk()
            ->assertJsonPath('friend_id', $friend->id)
            ->assertJsonPath('duplicate', false);

        $this->assertDatabaseHas('replies', [
            'friend_id' => $friend->id,
            'message_id' => $message->id,
            'phone' => '5491122334455',
            'body' => 'Gracias, amén.',
            'provider_message_id' => 'wamid.123',
        ]);
    }

    public function test_it_ignores_duplicate_provider_message_ids(): void
    {
        $friend = Friend::factory()->create(['phone' => '5491122334455']);

        $payload = [
            'phone' => '5491122334455',
            'text' => 'Amén.',
            'message_id' => 'wamid.duplicate',
            'timestamp' => now()->timestamp,
        ];

        $this->withHeader('X-Webhook-Token', 'test-webhook-token')
            ->postJson('/api/webhooks/whatsapp', $payload)
            ->assertOk();

        $this->withHeader('X-Webhook-Token', 'test-webhook-token')
            ->postJson('/api/webhooks/whatsapp', $payload)
            ->assertOk()
            ->assertJsonPath('duplicate', true);

        $this->assertDatabaseCount('replies', 1);
    }

    public function test_it_stores_a_reaction_and_links_it_to_the_sent_message(): void
    {
        $friend = Friend::factory()->create(['phone' => '5491122334455']);
        $message = Message::factory()->for($friend)->create(['provider_message_id' => 'wamid.gospel']);

        $this->withHeader('X-Webhook-Token', 'test-webhook-token')
            ->postJson('/api/webhooks/whatsapp', [
                'phone' => '5491122334455',
                'text' => 'Reaccionó con ❤️',
                'message_id' => 'wamid.reaction',
                'target_message_id' => 'wamid.gospel',
                'timestamp' => now()->timestamp,
                'type' => 'reaction',
            ])
            ->assertOk();

        $this->assertDatabaseHas('replies', [
            'friend_id' => $friend->id,
            'message_id' => $message->id,
            'body' => 'Reaccionó con ❤️',
            'provider_message_id' => 'wamid.reaction',
        ]);
    }

    public function test_it_stores_an_audio_as_a_reply_marker(): void
    {
        $friend = Friend::factory()->create(['phone' => '5491122334455']);
        $message = Message::factory()->for($friend)->create();

        $this->withHeader('X-Webhook-Token', 'test-webhook-token')
            ->postJson('/api/webhooks/whatsapp', [
                'phone' => '5491122334455',
                'text' => '🎤 Mensaje de voz',
                'message_id' => 'wamid.audio',
                'timestamp' => now()->timestamp,
                'type' => 'audio',
            ])
            ->assertOk();

        $this->assertDatabaseHas('replies', [
            'friend_id' => $friend->id,
            'message_id' => $message->id,
            'body' => '🎤 Mensaje de voz',
            'provider_message_id' => 'wamid.audio',
        ]);
    }

    public function test_it_keeps_only_one_reply_per_friend_per_day(): void
    {
        $friend = Friend::factory()->create(['phone' => '5491122334455']);

        $this->withHeader('X-Webhook-Token', 'test-webhook-token')
            ->postJson('/api/webhooks/whatsapp', [
                'phone' => '5491122334455',
                'text' => 'Primera respuesta.',
                'message_id' => 'wamid.first',
                'timestamp' => now()->timestamp,
            ])
            ->assertOk();

        $this->withHeader('X-Webhook-Token', 'test-webhook-token')
            ->postJson('/api/webhooks/whatsapp', [
                'phone' => '5491122334455',
                'text' => 'Segunda respuesta.',
                'message_id' => 'wamid.second',
                'timestamp' => now()->timestamp,
            ])
            ->assertOk()
            ->assertJsonPath('ignored', true);

        $this->assertDatabaseCount('replies', 1);
        $this->assertDatabaseHas('replies', [
            'friend_id' => $friend->id,
            'body' => 'Primera respuesta.',
        ]);
        $this->assertDatabaseMissing('replies', ['body' => 'Segunda respuesta.']);
    }

    public function test_it_ignores_messages_from_unknown_numbers(): void
    {
        $this->withHeader('X-Webhook-Token', 'test-webhook-token')
            ->postJson('/api/webhooks/whatsapp', [
                'phone' => '5491199999999',
                'text' => 'Hola, ¿quién sos?',
                'message_id' => 'wamid.unknown',
                'timestamp' => now()->timestamp,
            ])
            ->assertOk()
            ->assertJsonPath('ignored', true);

        $this->assertDatabaseCount('replies', 0);
    }

    public function test_it_rejects_a_request_with_the_wrong_token(): void
    {
        $this->withHeader('X-Webhook-Token', 'wrong-token')
            ->postJson('/api/webhooks/whatsapp', [
                'phone' => '5491122334455',
                'text' => 'Hola',
            ])
            ->assertUnauthorized();
    }
}
