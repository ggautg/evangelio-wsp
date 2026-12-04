<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Driver de WhatsApp
    |--------------------------------------------------------------------------
    |
    | "log" guarda los envíos en la base sin salir a la red (ideal para probar).
    | "baileys" usa el puente gratuito de Node incluido en whatsapp-bridge/.
    |
    */

    'driver' => env('WHATSAPP_DRIVER', 'log'),

    'bridge_url' => env('WHATSAPP_BRIDGE_URL', 'http://127.0.0.1:3001'),

    'bridge_token' => env('WHATSAPP_BRIDGE_TOKEN', ''),

    /*
    |--------------------------------------------------------------------------
    | Webhook de respuestas
    |--------------------------------------------------------------------------
    |
    | El puente reenvía los mensajes entrantes a /api/webhooks/whatsapp con
    | este token en el header X-Webhook-Token.
    |
    */

    'webhook_token' => env('WHATSAPP_WEBHOOK_TOKEN', ''),

    /*
    |--------------------------------------------------------------------------
    | Pausa entre envíos
    |--------------------------------------------------------------------------
    |
    | Una pequeña espera ayuda a que WhatsApp no marque la cuenta como spam.
    |
    */

    'send_delay_ms' => (int) env('WHATSAPP_SEND_DELAY_MS', 0),

];
