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

class MidtransPaymentDriver implements PaymentServiceInterface
{
    protected string $serverKey;
    protected bool $isProduction;

    public function __construct()
    {
        $this->serverKey = config('services.midtrans.server_key', 'SB-Mid-server-xxxx');
        $this->isProduction = config('services.midtrans.is_production', false);
    }

    public function createPayment(Transaction $transaction, string $method): Payment
    {
        // Midtrans Snap / Core API sandbox integration logic
        $endpoint = $this->isProduction
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

        $payload = [
            'transaction_details' => [
                'order_id' => $transaction->ref,
                'gross_amount' => (int) $transaction->amount,
            ],
            'customer_details' => [
                'first_name' => $transaction->student->name,
                'email' => $transaction->user->email,
                'phone' => $transaction->user->phone ?? '081234567890',
            ],
            'item_details' => [
                [
                    'id' => 'TOPUP-' . $transaction->student_id,
                    'price' => (int) $transaction->amount,
                    'quantity' => 1,
                    'name' => 'Top Up Uang Saku Santri: ' . $transaction->student->name,
                ]
            ],
        ];

        $paymentCode = 'SNAP-REDIRECT-URL';
        $providerRef = 'MIDTRANS-' . $transaction->ref;

        try {
            $response = Http::withBasicAuth($this->serverKey, '')
                ->post($endpoint, $payload);

            if ($response->successful()) {
                $resData = $response->json();
                $paymentCode = $resData['redirect_url'] ?? ($resData['token'] ?? 'snap-token');
            }
        } catch (\Exception $e) {
            Log::error("Midtrans API call failed: " . $e->getMessage());
        }

        return Payment::create([
            'transaction_id' => $transaction->id,
            'provider' => 'midtrans',
            'provider_ref' => $providerRef,
            'amount' => $transaction->amount,
            'status' => 'pending',
            'payment_code' => $paymentCode,
            'expires_at' => now()->addHours(24),
            'raw_payload' => ['midtrans_payload' => $payload],
        ]);
    }

    public function verifyWebhook(array $payload, array $headers = []): bool
    {
        $orderId = $payload['order_id'] ?? '';
        $statusCode = $payload['status_code'] ?? '';
        $grossAmount = $payload['gross_amount'] ?? '';
        $signatureKey = $payload['signature_key'] ?? '';

        if (empty($orderId) || empty($statusCode) || empty($grossAmount) || empty($signatureKey)) {
            return false;
        }

        $calculatedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $this->serverKey);
        return hash_equals($calculatedSignature, $signatureKey);
    }

    public function processWebhook(array $payload): ?Transaction
    {
        $orderId = $payload['order_id'] ?? null;
        $transactionStatus = $payload['transaction_status'] ?? null;
        $fraudStatus = $payload['fraud_status'] ?? null;

        if (!$orderId) {
            return null;
        }

        $isSuccess = false;
        if ($transactionStatus == 'capture') {
            if ($fraudStatus == 'accept') {
                $isSuccess = true;
            }
        } else if ($transactionStatus == 'settlement') {
            $isSuccess = true;
        }

        return DB::transaction(function () use ($orderId, $isSuccess, $transactionStatus, $payload) {
            $transaction = Transaction::where('ref', $orderId)->lockForUpdate()->first();

            if (!$transaction || $transaction->status === 'success') {
                return $transaction;
            }

            if ($isSuccess) {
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
                    'body' => "Top up sebesar Rp " . number_format($transaction->amount, 0, ',', '.') . " via Midtrans telah berhasil.",
                    'transaction_id' => $transaction->id,
                ]);
            } else if (in_array($transactionStatus, ['cancel', 'deny', 'expire'])) {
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
