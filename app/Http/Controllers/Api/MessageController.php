<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MessageResource;
use App\Models\Message;
use App\Services\GospelSender;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Throwable;

class MessageController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return MessageResource::collection(
            Message::with(['friend', 'dailyGospel'])->latest('id')->limit(100)->get(),
        );
    }

    public function send(Request $request, GospelSender $sender): JsonResponse
    {
        $data = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'force' => ['sometimes', 'boolean'],
        ]);

        $date = isset($data['date'])
            ? Carbon::createFromFormat('Y-m-d', $data['date'], config('gospel.timezone'))->startOfDay()
            : today(config('gospel.timezone'));

        try {
            $summary = $sender->sendDaily($date, $request->boolean('force'));
        } catch (Throwable $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json(['summary' => $summary]);
    }
}
