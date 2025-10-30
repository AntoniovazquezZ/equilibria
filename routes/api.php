<?php

use App\Http\Controllers\WhatsAppWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// WhatsApp Webhook routes (no auth required for Twilio webhooks)
Route::post('/whatsapp/webhook', [WhatsAppWebhookController::class, 'webhook']);
Route::get('/whatsapp/webhook', [WhatsAppWebhookController::class, 'verify']);
