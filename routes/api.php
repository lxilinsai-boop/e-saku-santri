<?php

use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/payment', [WebhookController::class, 'handlePaymentWebhook'])->name('webhooks.payment');
Route::post('/webhooks/mock-trigger', [WebhookController::class, 'triggerMockPayment'])->name('webhooks.mock-trigger');
