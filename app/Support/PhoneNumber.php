<?php

namespace App\Support;

final class PhoneNumber
{
    /**
     * Leave only digits so numbers compare consistently between the app and WhatsApp.
     */
    public static function normalize(?string $phone): string
    {
        return preg_replace('/\D+/', '', (string) $phone) ?? '';
    }
}
