<?php

namespace Tests\Feature;

use App\Services\GospelFetcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class GospelFetcherTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_fetches_and_stores_the_daily_gospel(): void
    {
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'type=liturgic_t')) {
                return Http::response('Viernes de la 1a semana de Adviento');
            }

            if (str_contains($request->url(), 'type=reading_lt')) {
                return Http::response('Evangelio según San Mateo <font dir="ltr">9,27-31.</font>');
            }

            return Http::response("Texto del evangelio de prueba.<br />\n&quot;Amén&quot;.<br /><br />Extraído de la Biblia: Libro del Pueblo de Dios.\n<br />Suscribite.");
        });

        $gospel = app(GospelFetcher::class)->store(today(config('gospel.timezone')));

        $this->assertSame('Viernes de la 1a semana de Adviento', $gospel->liturgical_title);
        $this->assertSame('Evangelio según San Mateo 9,27-31.', $gospel->reference);
        $this->assertSame("Texto del evangelio de prueba.\n\n\"Amén\".", $gospel->gospel_text);
        $this->assertSame('feed.evangelizo.org', $gospel->source);
        $this->assertDatabaseHas('daily_gospels', ['id' => $gospel->id]);
        $this->assertSame(
            today(config('gospel.timezone'))->toDateString(),
            $gospel->fresh()->date->toDateString(),
        );
    }

    public function test_it_rejects_an_invalid_feed_response(): void
    {
        Http::fake([
            '*' => Http::response('Error : wrong param « type »'),
        ]);

        $this->expectException(RuntimeException::class);

        app(GospelFetcher::class)->store(today(config('gospel.timezone')));
    }
}
