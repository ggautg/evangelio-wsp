<?php

namespace App\Services;

use App\Models\DailyGospel;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GospelFetcher
{
    /**
     * Download the gospel for the date and persist it, replacing a previous copy.
     */
    public function store(CarbonInterface $date): DailyGospel
    {
        $data = $this->fetch($date);

        $gospel = DailyGospel::whereDate('date', $date->toDateString())->first();

        if ($gospel) {
            $gospel->update($data + ['fetched_at' => now()]);

            return $gospel;
        }

        return DailyGospel::create(['date' => $date->toDateString()] + $data + ['fetched_at' => now()]);
    }

    /**
     * Return the stored gospel, downloading it only when it is missing.
     */
    public function ensure(CarbonInterface $date): DailyGospel
    {
        return DailyGospel::whereDate('date', $date->toDateString())->first()
            ?? $this->store($date);
    }

    /**
     * @return array{liturgical_title: ?string, reference: ?string, gospel_text: string, source: string}
     */
    public function fetch(CarbonInterface $date): array
    {
        $gospel = $this->request($date, ['type' => 'reading', 'content' => 'GSP']);

        if ($gospel === '') {
            throw new RuntimeException('La fuente del evangelio devolvió un texto vacío.');
        }

        return [
            'liturgical_title' => $this->liturgicalTitle($date),
            'reference' => $this->reference($date),
            'gospel_text' => $this->cleanText($gospel),
            'source' => (string) (parse_url((string) config('gospel.feed_url'), PHP_URL_HOST) ?: 'evangelizo.org'),
        ];
    }

    /**
     * @param  array<string, string>  $params
     */
    private function request(CarbonInterface $date, array $params): string
    {
        $response = Http::timeout(15)->retry(2, 250)->get((string) config('gospel.feed_url'), [
            'date' => $date->format('Ymd'),
            'lang' => config('gospel.lang'),
            ...$params,
        ]);

        if ($response->failed()) {
            throw new RuntimeException('No se pudo consultar la fuente del evangelio (HTTP '.$response->status().').');
        }

        $body = trim($response->body());

        if ($body === '' || str_contains($body, 'wrong param') || str_contains($body, 'Error :')) {
            throw new RuntimeException('La fuente del evangelio devolvió una respuesta inválida.');
        }

        return $body;
    }

    private function liturgicalTitle(CarbonInterface $date): ?string
    {
        try {
            return $this->request($date, ['type' => 'liturgic_t']);
        } catch (RuntimeException) {
            return null;
        }
    }

    private function reference(CarbonInterface $date): ?string
    {
        try {
            $reference = $this->cleanText($this->request($date, ['type' => 'reading_lt', 'content' => 'GSP']));

            return $reference !== '' ? $reference : null;
        } catch (RuntimeException) {
            return null;
        }
    }

    private function cleanText(string $text): string
    {
        $text = preg_replace('/<br\s*\/?>/i', "\n", $text) ?? $text;
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace(["\r\n", "\r", "\u{00A0}"], ["\n", "\n", ' '], $text);
        $text = preg_split('/\n\s*Extraído de la Biblia/iu', $text)[0] ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }
}
