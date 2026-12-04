<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Friend;
use App\Models\Message;
use App\Models\Reply;
use App\Support\PhoneNumber;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WhatsAppWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $expectedToken = (string) config('whatsapp.webhook_token');

        if ($expectedToken !== '' && ! hash_equals($expectedToken, (string) $request->header('X-Webhook-Token'))) {
            abort(401, 'Token de webhook inválido.');
        }

        $data = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'text' => ['required', 'string', 'max:4096'],
            'message_id' => ['nullable', 'string', 'max:255'],
            'target_message_id' => ['nullable', 'string', 'max:255'],
            'timestamp' => ['nullable', 'integer'],
            'name' => ['nullable', 'string', 'max:120'],
            'type' => ['nullable', 'in:text,audio,reaction'],
        ]);

        $phone = PhoneNumber::normalize($data['phone']);

        if ($phone === '') {
            return response()->json(['message' => 'El teléfono del remitente es inválido.'], 422);
        }

        $friend = Friend::where('phone', $phone)->first();

        if ($friend === null) {
            return response()->json([
                'ok' => true,
                'ignored' => true,
                'reason' => 'El número no está en la lista de amigos.',
            ]);
        }

        $targetMessageId = $data['target_message_id'] ?? null;

        $message = $targetMessageId
            ? Message::where('provider_message_id', $targetMessageId)->first()
            : Message::where('friend_id', $friend->id)->latest('id')->first();

        $receivedAt = isset($data['timestamp'])
            ? Carbon::createFromTimestamp($data['timestamp'])
            : now();

        $messageId = $data['message_id'] ?? null;

        if ($messageId !== null && $existing = Reply::where('provider_message_id', $messageId)->first()) {
            return response()->json([
                'ok' => true,
                'reply_id' => $existing->id,
                'friend_id' => $friend->id,
                'duplicate' => true,
            ]);
        }

        $alreadyAnsweredToday = Reply::where('friend_id', $friend->id)
            ->whereDate('received_at', $receivedAt->toDateString())
            ->exists();

        if ($alreadyAnsweredToday) {
            return response()->json([
                'ok' => true,
                'ignored' => true,
                'reason' => 'Ya se guardó una respuesta de este amigo hoy.',
                'friend_id' => $friend->id,
            ]);
        }

        $attributes = [
            'friend_id' => $friend->id,
            'message_id' => $message?->id,
            'phone' => $phone,
            'body' => $data['text'],
            'received_at' => $receivedAt,
            'raw' => $request->only([
                'phone',
                'text',
                'message_id',
                'target_message_id',
                'timestamp',
                'name',
                'type',
            ]),
        ];

        $reply = $messageId !== null
            ? Reply::firstOrCreate(['provider_message_id' => $messageId], $attributes)
            : Reply::create($attributes);

        return response()->json([
            'ok' => true,
            'reply_id' => $reply->id,
            'friend_id' => $friend->id,
            'duplicate' => ! $reply->wasRecentlyCreated,
        ]);
    }
}
