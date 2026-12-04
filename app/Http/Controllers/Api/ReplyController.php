<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReplyResource;
use App\Models\Reply;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ReplyController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return ReplyResource::collection(
            Reply::with(['friend', 'message.dailyGospel'])
                ->latest('received_at')
                ->limit(100)
                ->get(),
        );
    }

    public function destroy(Reply $reply): Response
    {
        $reply->delete();

        return response()->noContent();
    }
}
