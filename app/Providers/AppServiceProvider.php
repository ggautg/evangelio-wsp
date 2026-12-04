<?php

namespace App\Providers;

use App\Services\WhatsApp\BaileysGateway;
use App\Services\WhatsApp\LogGateway;
use App\Services\WhatsApp\WhatsAppGateway;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(WhatsAppGateway::class, function (): WhatsAppGateway {
            return match (config('whatsapp.driver')) {
                'baileys' => new BaileysGateway,
                default => new LogGateway,
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
