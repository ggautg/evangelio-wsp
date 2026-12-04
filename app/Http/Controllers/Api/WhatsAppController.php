<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\WhatsApp\WhatsAppGateway;
use Illuminate\Http\JsonResponse;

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
}
