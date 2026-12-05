<?php

use App\Http\Controllers\Api\FriendController;
use App\Http\Controllers\Api\GospelController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\OverviewController;
use App\Http\Controllers\Api\WhatsAppController;
use App\Http\Controllers\Api\WhatsAppWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/overview', OverviewController::class);

Route::get('/friends', [FriendController::class, 'index']);
Route::post('/friends', [FriendController::class, 'store']);
Route::put('/friends/{friend}', [FriendController::class, 'update']);
Route::delete('/friends/{friend}', [FriendController::class, 'destroy']);

Route::post('/gospel/refresh', GospelController::class);

Route::get('/messages', [MessageController::class, 'index']);
Route::post('/messages/send', [MessageController::class, 'send']);

Route::get('/whatsapp/status', [WhatsAppController::class, 'status']);
Route::get('/whatsapp/qr', [WhatsAppController::class, 'qr']);
Route::post('/whatsapp/restart', [WhatsAppController::class, 'restart']);

Route::post('/webhooks/whatsapp', WhatsAppWebhookController::class);
