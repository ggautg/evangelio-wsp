<?php

namespace App\Services\WhatsApp;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class BaileysGateway implements WhatsAppGateway
{
    public function send(string $phone, string $message): string
    {
        try {
            $response = $this->client(20)->post('/send', [
                'to' => $phone,
                'text' => $message,
            ]);
        } catch (ConnectionException) {
            throw new RuntimeException('No se pudo contactar al puente de WhatsApp. Iniciá Node con npm start en whatsapp-bridge.');
        }

        if ($response->failed()) {
            $detail = $response->json('error') ?? $response->body();
            throw new RuntimeException('El puente de WhatsApp respondió con un error: '.$detail);
        }

        $messageId = $response->json('message_id');

        if (! is_string($messageId) || $messageId === '') {
            throw new RuntimeException('El puente de WhatsApp no devolvió el id del mensaje.');
        }

        return $messageId;
    }

    public function status(): array
    {
        try {
            $response = $this->client(3)->get('/status');

            if ($response->failed()) {
                throw new RuntimeException('HTTP '.$response->status());
            }

            $payload = $response->json();
            $connected = (bool) ($payload['connected'] ?? false);

            return [
                'driver' => 'baileys',
                'connected' => $connected,
                'phone' => $payload['phone'] ?? null,
                'label' => $connected ? 'WhatsApp conectado' : 'WhatsApp desconectado',
                'detail' => $connected
                    ? 'El teléfono está vinculado y listo para enviar.'
                    : 'El puente está activo pero el teléfono todavía no está vinculado.',
            ];
        } catch (ConnectionException|RuntimeException $exception) {
            return [
                'driver' => 'baileys',
                'connected' => false,
                'phone' => null,
                'label' => 'Puente sin conexión',
                'detail' => 'No se pudo contactar al puente en '.config('whatsapp.bridge_url').'. Iniciá Node con npm start en whatsapp-bridge.',
            ];
        }
    }

    public function qr(): array
    {
        try {
            $response = $this->client(5)->get('/qr');

            if ($response->failed()) {
                throw new RuntimeException('HTTP '.$response->status());
            }

            $payload = $response->json();

            return [
                'connected' => (bool) ($payload['connected'] ?? false),
                'qr' => $payload['qr'] ?? null,
                'detail' => $payload['detail'] ?? '',
            ];
        } catch (ConnectionException|RuntimeException $exception) {
            return [
                'connected' => false,
                'qr' => null,
                'detail' => 'No se pudo contactar al puente de WhatsApp. Revisá que esté corriendo en '.config('whatsapp.bridge_url').'.',
            ];
        }
    }

    public function restart(): array
    {
        try {
            $response = $this->client(10)->post('/restart');

            if ($response->failed()) {
                $detail = $response->json('error') ?? ('HTTP '.$response->status());

                return [
                    'ok' => false,
                    'detail' => 'No se pudo reiniciar la conexión: '.$detail,
                ];
            }

            return [
                'ok' => true,
                'detail' => $response->json('detail') ?? 'Reiniciando la conexión de WhatsApp…',
            ];
        } catch (ConnectionException|RuntimeException $exception) {
            return [
                'ok' => false,
                'detail' => 'No se pudo contactar al puente en '.config('whatsapp.bridge_url').'. Iniciá Node con npm start en whatsapp-bridge.',
            ];
        }
    }

    private function client(int $timeout): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('whatsapp.bridge_url'), '/'))
            ->withToken((string) config('whatsapp.bridge_token'))
            ->acceptJson()
            ->timeout($timeout);
    }
}
