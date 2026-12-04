<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DailyGospelResource;
use App\Services\GospelFetcher;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class GospelController extends Controller
{
    public function __invoke(Request $request, GospelFetcher $fetcher): JsonResponse
    {
        $data = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $date = isset($data['date'])
            ? Carbon::createFromFormat('Y-m-d', $data['date'], config('gospel.timezone'))->startOfDay()
            : today(config('gospel.timezone'));

        try {
            $gospel = $fetcher->store($date);
        } catch (Throwable $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'gospel' => (new DailyGospelResource($gospel))->toArray(request()),
        ]);
    }
}
