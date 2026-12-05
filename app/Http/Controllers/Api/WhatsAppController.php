<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\WhatsApp\WhatsAppGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class WhatsAppController extends Controller
{
    public function status(WhatsAppGateway $gateway): JsonResponse
    {
        return response()->json($gateway->status());
    }

    public function qr(WhatsAppGateway $gateway): JsonResponse
    {
        return response()->json($gateway->qr());
    }

    public function restart(WhatsAppGateway $gateway): JsonResponse
    {
        $result = $gateway->restart();
        Cache::forget('whatsapp.status');

        return response()->json($result, $result['ok'] ? 200 : 503);
    }
}
