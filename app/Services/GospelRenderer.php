<?php

namespace App\Services;

use App\Models\DailyGospel;
use App\Models\Friend;

class GospelRenderer
{
    /**
     * Build the WhatsApp message: greeting, gospel and farewell with the bot details.
     */
    public function render(DailyGospel $gospel, ?Friend $friend = null): string
    {
        $date = $gospel->date->copy()->locale(config('app.locale'));

        $lines = [
            $friend?->name
                ? '¡La paz esté contigo, '.$friend->name.'! 🙏'
                : '¡La paz esté contigo! 🙏',
            '',
            '✝️ *Evangelio del día*',
            '_'.$date->translatedFormat('l, j \d\e F \d\e Y').'_',
        ];

        if ($gospel->reference) {
            $lines[] = '';
            $lines[] = '*'.$gospel->reference.'*';
        }

        if ($gospel->liturgical_title) {
            $lines[] = '';
            $lines[] = '*'.$gospel->liturgical_title.'*';
        }

        $lines[] = '';
        $lines[] = $gospel->gospel_text;
        $lines[] = '';
        $lines[] = 'Que la Palabra de Dios ilumine tu día. 🙌';
        $lines[] = '';
        $lines[] = '—';
        $lines[] = 'Fuente: '.$gospel->source;
        $lines[] = 'Enviado por *'.config('gospel.bot_name').'* · Mensaje automático';

        if ($contact = config('gospel.bot_contact')) {
            $lines[] = 'Contacto: '.$contact;
        }

        return implode("\n", $lines);
    }
}
