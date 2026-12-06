<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Fuente del evangelio
    |--------------------------------------------------------------------------
    |
    | Evangelizo publica el evangelio diario en español como texto plano.
    | El servicio solo acepta fechas dentro de los próximos 30 días.
    |
    */

    'feed_url' => env('GOSPEL_FEED_URL', 'https://feed.evangelizo.org/v3/reader.php'),

    'lang' => env('GOSPEL_LANG', 'SP'),

    /*
    |--------------------------------------------------------------------------
    | Horario de envío
    |--------------------------------------------------------------------------
    */

    'timezone' => env('GOSPEL_TIMEZONE', 'America/Argentina/Buenos_Aires'),

    'send_at' => env('GOSPEL_SEND_AT', '07:00'),

    /*
    |--------------------------------------------------------------------------
    | Datos del bot en la despedida
    |--------------------------------------------------------------------------
    |
    | El nombre y el contacto se agregan al final de cada mensaje enviado.
    |
    */

    'bot_name' => env('GOSPEL_BOT_NAME', 'Evangelio del Día'),

    'bot_contact' => env('GOSPEL_BOT_CONTACT'),

];
