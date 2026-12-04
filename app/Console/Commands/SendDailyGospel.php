<?php

namespace App\Console\Commands;

use App\Services\GospelSender;
use Carbon\Carbon;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('gospel:send {--date= : Fecha con formato YYYY-MM-DD} {--force : Reenviar aunque ya se haya enviado}')]
#[Description('Obtiene el evangelio del día y lo envía por WhatsApp a los amigos activos')]
class SendDailyGospel extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(GospelSender $sender): int
    {
        try {
            $date = $this->option('date')
                ? Carbon::parse((string) $this->option('date'), config('gospel.timezone'))->startOfDay()
                : today(config('gospel.timezone'));

            $summary = $sender->sendDaily($date, (bool) $this->option('force'));
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Evangelio del %s: %d enviados, %d omitidos, %d fallidos (de %d amigos activos).',
            $summary['date'],
            $summary['sent'],
            $summary['skipped'],
            $summary['failed'],
            $summary['total'],
        ));

        return self::SUCCESS;
    }
}
