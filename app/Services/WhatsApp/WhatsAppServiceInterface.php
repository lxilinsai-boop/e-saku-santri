<?php

namespace App\Services\WhatsApp;

use App\Models\Transaction;

interface WhatsAppServiceInterface
{
    /**
     * Build formatted message text for withdrawal receipt.
     */
    public function formatWithdrawalMessage(Transaction $transaction): string;

    /**
     * Send or generate link for WhatsApp message.
     */
    public function sendWithdrawalReceipt(Transaction $transaction): array;
}
