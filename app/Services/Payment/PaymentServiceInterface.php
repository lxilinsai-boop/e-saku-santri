<?php

namespace App\Services\Payment;

use App\Models\Payment;
use App\Models\Transaction;

interface PaymentServiceInterface
{
    /**
     * Create a payment record & request details from the gateway.
     */
    public function createPayment(Transaction $transaction, string $method): Payment;

    /**
     * Verify the signature or token from gateway webhook.
     */
    public function verifyWebhook(array $payload, array $headers = []): bool;

    /**
     * Process validated webhook payload and update status/balance.
     */
    public function processWebhook(array $payload): ?Transaction;
}
