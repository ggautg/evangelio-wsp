<?php

namespace App\Services\WhatsApp;

interface WhatsAppGateway
{
    /**
     * Send a text message and return the provider message id.
     */
    public function send(string $phone, string $message): string;

    /**
     * @return array{driver: string, connected: bool, label: string, detail: string, phone?: ?string}
     */
    public function status(): array;

    /**
     * @return array{connected: bool, qr: ?string, detail: string}
     */
    public function qr(): array;

    /**
     * @return array{ok: bool, detail: string}
     */
    public function restart(): array;
}
