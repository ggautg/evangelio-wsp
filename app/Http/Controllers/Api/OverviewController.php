<?php

namespace App\Http\Controllers\Api;

use App\Enums\MessageStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\DailyGospelResource;
use App\Models\Friend;
use App\Models\Message;
use App\Models\Reply;
use App\Services\GospelFetcher;
use App\Services\WhatsApp\WhatsAppGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Throwable;

class OverviewController extends Controller
{
    public function __invoke(GospelFetcher $fetcher, WhatsAppGateway $gateway): JsonResponse
    {
        $today = today(config('gospel.timezone'));
        $gospel = null;
        $gospelError = null;

        try {
            $gospel = $fetcher->ensure($today);
        } catch (Throwable $exception) {
            $gospelError = $exception->getMessage();
        }

        return response()->json([
            'gospel' => $gospel ? (new DailyGospelResource($gospel))->toArray(request()) : null,
            'gospel_error' => $gospelError,
            'stats' => [
                'friends' => Friend::count(),
                'active_friends' => Friend::active()->count(),
                'sent_today' => Message::whereDate('sent_at', $today)
                    ->where('status', MessageStatus::Sent)
                    ->count(),
                'replies_today' => Reply::whereDate('received_at', $today)->count(),
            ],
            'whatsapp' => Cache::remember('whatsapp.status', 5, fn () => $gateway->status()),
        ]);
    }
}
