<?php

namespace Tests\Feature;

use App\Models\Friend;
use App\Models\Message;
use App\Services\GospelSender;
use App\Services\WhatsApp\WhatsAppGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SendDailyGospelTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_sends_the_gospel_only_to_active_friends(): void
    {
        $this->fakeFeed();

        $gateway = $this->fakeGateway();
        $this->app->instance(WhatsAppGateway::class, $gateway);

        $active = Friend::factory()->create(['active' => true]);
        $inactive = Friend::factory()->inactive()->create();

        $summary = app(GospelSender::class)->sendDaily(today(config('gospel.timezone')));

        $this->assertSame(1, $summary['sent']);
        $this->assertSame(1, $summary['total']);
        $this->assertSame(0, $summary['failed']);
        $this->assertCount(1, $gateway->sent);
        $this->assertSame($active->phone, $gateway->sent[0]['phone']);
        $this->assertStringContainsString('Evangelio del día', $gateway->sent[0]['message']);
        $this->assertStringContainsString('Evangelio según San Mateo 9,27-31.', $gateway->sent[0]['message']);
        $this->assertStringContainsString('¡La paz esté contigo, '.$active->name.'!', $gateway->sent[0]['message']);
        $this->assertStringContainsString('Enviado por *'.config('gospel.bot_name').'*', $gateway->sent[0]['message']);

        $this->assertDatabaseHas('messages', [
            'friend_id' => $active->id,
            'status' => 'sent',
        ]);
        $this->assertDatabaseMissing('messages', [
            'friend_id' => $inactive->id,
        ]);
    }

    public function test_it_skips_friends_that_already_received_the_gospel_unless_forced(): void
    {
        $this->fakeFeed();

        $gateway = $this->fakeGateway();
        $this->app->instance(WhatsAppGateway::class, $gateway);

        Friend::factory()->create();
        $sender = app(GospelSender::class);

        $sender->sendDaily(today(config('gospel.timezone')));
        $secondRun = $sender->sendDaily(today(config('gospel.timezone')));

        $this->assertSame(0, $secondRun['sent']);
        $this->assertSame(1, $secondRun['skipped']);
        $this->assertCount(1, $gateway->sent);

        $forced = $sender->sendDaily(today(config('gospel.timezone')), force: true);

        $this->assertSame(1, $forced['sent']);
        $this->assertCount(2, $gateway->sent);
        $this->assertSame(1, Message::count());
    }

    public function test_it_records_a_failed_message_when_the_gateway_fails(): void
    {
        $this->fakeFeed();

        $this->app->instance(WhatsAppGateway::class, new class implements WhatsAppGateway
        {
            public function send(string $phone, string $message): string
            {
                throw new \RuntimeException('Teléfono inválido');
            }

            public function status(): array
            {
                return ['driver' => 'fake', 'connected' => false, 'label' => 'Fake', 'detail' => ''];
            }

            public function qr(): array
            {
                return ['connected' => false, 'qr' => null, 'detail' => ''];
            }
        });

        $friend = Friend::factory()->create();

        $summary = app(GospelSender::class)->sendDaily(today(config('gospel.timezone')));

        $this->assertSame(1, $summary['failed']);
        $this->assertDatabaseHas('messages', [
            'friend_id' => $friend->id,
            'status' => 'failed',
            'error' => 'Teléfono inválido',
        ]);
    }

    private function fakeFeed(): void
    {
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'type=liturgic_t')) {
                return Http::response('Viernes de la 1a semana de Adviento');
            }

            if (str_contains($request->url(), 'type=reading_lt')) {
                return Http::response('Evangelio según San Mateo <font dir="ltr">9,27-31.</font>');
            }

            return Http::response("Texto del evangelio de prueba.\n\nExtraído de la Biblia: Libro del Pueblo de Dios.");
        });
    }

    private function fakeGateway(): object
    {
        return new class implements WhatsAppGateway
        {
            /**
             * @var array<int, array{phone: string, message: string}>
             */
            public array $sent = [];

            public function send(string $phone, string $message): string
            {
                $this->sent[] = ['phone' => $phone, 'message' => $message];

                return 'fake-'.count($this->sent);
            }

            public function status(): array
            {
                return ['driver' => 'fake', 'connected' => true, 'label' => 'Fake', 'detail' => ''];
            }

            public function qr(): array
            {
                return ['connected' => true, 'qr' => null, 'detail' => ''];
            }
        };
    }
}
