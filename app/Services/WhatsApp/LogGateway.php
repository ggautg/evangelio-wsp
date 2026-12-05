<?php

namespace App\Services\WhatsApp;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LogGateway implements WhatsAppGateway
{
    public function send(string $phone, string $message): string
    {
        Log::info('WhatsApp (simulación): mensaje registrado sin enviar.', [
            'phone' => $phone,
            'length' => mb_strlen($message),
        ]);

        return 'log-'.Str::uuid();
    }

    public function status(): array
    {
        return [
            'driver' => 'log',
            'connected' => true,
            'label' => 'Modo simulación',
            'detail' => 'Los mensajes se guardan en la base pero no salen a WhatsApp. Activá el puente Baileys para enviarlos de verdad.',
        ];
    }

    public function qr(): array
    {
        return [
            'connected' => false,
            'qr' => null,
            'detail' => 'El modo simulación no necesita vincular un teléfono.',
        ];
    }

    public function restart(): array
    {
        return [
            'ok' => false,
            'detail' => 'El modo simulación no usa una conexión real de WhatsApp.',
        ];
    }
}
