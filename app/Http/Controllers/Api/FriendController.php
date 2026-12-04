<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\FriendRequest;
use App\Http\Resources\FriendResource;
use App\Models\Friend;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class FriendController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return FriendResource::collection(
            Friend::orderByDesc('active')->orderBy('name')->get(),
        );
    }

    public function store(FriendRequest $request): FriendResource
    {
        $friend = Friend::create($request->validated());

        return new FriendResource($friend);
    }

    public function update(FriendRequest $request, Friend $friend): FriendResource
    {
        $friend->update($request->validated());

        return new FriendResource($friend);
    }

    public function destroy(Friend $friend): Response
    {
        $friend->delete();

        return response()->noContent();
    }
}
