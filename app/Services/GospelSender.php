<?php

namespace App\Services;

use App\Enums\MessageStatus;
use App\Models\Friend;
use App\Models\Message;
use App\Services\WhatsApp\WhatsAppGateway;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;
use Throwable;

class GospelSender
{
    public function __construct(
        private GospelFetcher $fetcher,
        private GospelRenderer $renderer,
        private WhatsAppGateway $gateway,
    ) {}

    /**
     * @return array{sent: int, skipped: int, failed: int, total: int, date: string}
     */
    public function sendDaily(?CarbonInterface $date = null, bool $force = false): array
    {
        $date ??= today(config('gospel.timezone'));
        $gospel = $this->fetcher->store($date);

        $summary = [
            'sent' => 0,
            'skipped' => 0,
            'failed' => 0,
            'total' => 0,
            'date' => $gospel->date->toDateString(),
        ];

        $friends = Friend::active()->orderBy('id')->get();
        $summary['total'] = $friends->count();
        $isFirstSend = true;

        foreach ($friends as $friend) {
            $message = Message::firstOrNew([
                'friend_id' => $friend->id,
                'daily_gospel_id' => $gospel->id,
            ]);

            if (! $force && $message->exists && $message->status === MessageStatus::Sent) {
                $summary['skipped']++;

                continue;
            }

            $body = $this->renderer->render($gospel, $friend);

            if (! $isFirstSend && config('whatsapp.send_delay_ms') > 0) {
                usleep((int) config('whatsapp.send_delay_ms') * 1000);
            }
            $isFirstSend = false;

            $message->fill([
                'body' => $body,
                'provider' => config('whatsapp.driver'),
                'status' => MessageStatus::Pending,
                'provider_message_id' => null,
                'error' => null,
                'sent_at' => null,
            ]);

            try {
                $messageId = $this->gateway->send($friend->phone, $body);

                $message->fill([
                    'status' => MessageStatus::Sent,
                    'provider_message_id' => $messageId,
                    'sent_at' => now(),
                ])->save();

                $summary['sent']++;
            } catch (Throwable $exception) {
                $message->fill([
                    'status' => MessageStatus::Failed,
                    'error' => Str::limit($exception->getMessage(), 500),
                ])->save();

                $summary['failed']++;
            }
        }

        return $summary;
    }
}
