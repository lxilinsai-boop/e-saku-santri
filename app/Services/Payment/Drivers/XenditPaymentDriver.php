<?php

namespace App\Services\Payment\Drivers;

use App\Models\Notification;
use App\Models\Payment;
use App\Models\Student;
use App\Models\Transaction;
use App\Services\Payment\PaymentServiceInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class XenditPaymentDriver implements PaymentServiceInterface
{
    protected string $secretKey;
    protected string $webhookToken;

    public function __construct()
    {
        $this->secretKey = config('services.xendit.secret_key', 'xnd_development_xxxx');
        $this->webhookToken = config('services.xendit.webhook_token', 'xnd_webhook_token_xxxx');
    }

    public function createPayment(Transaction $transaction, string $method): Payment
    {
        $endpoint = 'https://api.xendit.co/v2/invoices';

        $payload = [
            'external_id' => $transaction->ref,
            'amount' => (int) $transaction->amount,
            'payer_email' => $transaction->user->email,
            'description' => 'Top Up Uang Saku Santri: ' . $transaction->student->name,
        ];

        $invoiceUrl = 'https://checkout-staging.xendit.co/web/' . $transaction->ref;
        $providerRef = 'XENDIT-' . $transaction->ref;

        try {
            $response = Http::withBasicAuth($this->secretKey, '')
                ->post($endpoint, $payload);

            if ($response->successful()) {
                $resData = $response->json();
                $invoiceUrl = $resData['invoice_url'] ?? $invoiceUrl;
                $providerRef = $resData['id'] ?? $providerRef;
            }
        } catch (\Exception $e) {
            Log::error("Xendit API call failed: " . $e->getMessage());
        }

        return Payment::create([
            'transaction_id' => $transaction->id,
            'provider' => 'xendit',
            'provider_ref' => $providerRef,
            'amount' => $transaction->amount,
            'status' => 'pending',
            'payment_code' => $invoiceUrl,
            'expires_at' => now()->addHours(24),
            'raw_payload' => ['xendit_payload' => $payload],
        ]);
    }

    public function verifyWebhook(array $payload, array $headers = []): bool
    {
        $token = $headers['x-callback-token'][0] ?? ($headers['X-CALLBACK-TOKEN'][0] ?? null);
        if ($this->webhookToken && $token) {
            return hash_equals($this->webhookToken, $token);
        }
        return true;
    }

    public function processWebhook(array $payload): ?Transaction
    {
        $externalId = $payload['external_id'] ?? null;
        $status = $payload['status'] ?? null;

        if (!$externalId) {
            return null;
        }

        return DB::transaction(function () use ($externalId, $status, $payload) {
            $transaction = Transaction::where('ref', $externalId)->lockForUpdate()->first();

            if (!$transaction || $transaction->status === 'success') {
                return $transaction;
            }

            if ($status === 'PAID' || $status === 'SETTLED') {
                $student = Student::where('id', $transaction->student_id)->lockForUpdate()->first();
                $student->balance += $transaction->amount;
                $student->save();

                $transaction->status = 'success';
                $transaction->balance_after = $student->balance;
                $transaction->save();

                if ($transaction->payment) {
                    $transaction->payment->update([
                        'status' => 'success',
                        'paid_at' => now(),
                        'raw_payload' => $payload,
                    ]);
                }

                Notification::create([
                    'user_id' => $student->parent_id,
                    'title' => 'Uang Masuk Berhasil',
                    'body' => "Top up sebesar Rp " . number_format($transaction->amount, 0, ',', '.') . " via Xendit telah berhasil.",
                    'transaction_id' => $transaction->id,
                ]);
            } else if ($status === 'EXPIRED') {
                $transaction->status = 'failed';
                $transaction->save();

                if ($transaction->payment) {
                    $transaction->payment->update([
                        'status' => 'failed',
                        'raw_payload' => $payload,
                    ]);
                }
            }

            return $transaction;
        });
    }
}
