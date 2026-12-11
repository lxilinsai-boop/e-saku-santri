<?php

namespace App\Services\Payment\Drivers;

use App\Models\Notification;
use App\Models\Payment;
use App\Models\Student;
use App\Models\Transaction;
use App\Services\Payment\PaymentServiceInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MockPaymentDriver implements PaymentServiceInterface
{
    public function createPayment(Transaction $transaction, string $method): Payment
    {
        $code = '';
        if ($method === 'QRIS') {
            // Simulated QRIS payload/image URL
            $code = '00020101021126580014ID.LINKAJA.WWW011893600911000000000002152026092412345653033605802ID5917Pesantren E-Saku6007BANDUNG61054011562070703A016304';
        } else {
            // Simulated Virtual Account / Bank Transfer
            $code = '8839' . rand(10000000, 99999999);
        }

        return Payment::create([
            'transaction_id' => $transaction->id,
            'provider' => 'mock',
            'provider_ref' => 'MOCK-' . time() . '-' . rand(100, 999),
            'amount' => $transaction->amount,
            'status' => 'pending',
            'payment_code' => $code,
            'expires_at' => now()->addHours(24),
            'raw_payload' => [
                'provider' => 'mock_sandbox',
                'method' => $method,
                'created_at' => now()->toIso8601String(),
            ],
        ]);
    }

    public function verifyWebhook(array $payload, array $headers = []): bool
    {
        // For Mock sandbox mode, check if signature or key matches configured secret
        $secret = config('services.payment.mock_secret', 'mock_sandbox_secret_2026');
        if (isset($payload['signature'])) {
            $expected = hash('sha256', ($payload['order_id'] ?? '') . ($payload['status'] ?? '') . $secret);
            return hash_equals($expected, $payload['signature']);
        }
        return true; // default mock mode allows simulated triggers
    }

    public function processWebhook(array $payload): ?Transaction
    {
        $ref = $payload['order_id'] ?? $payload['ref'] ?? null;
        $status = $payload['status'] ?? 'success';

        if (!$ref) {
            return null;
        }

        return DB::transaction(function () use ($ref, $status, $payload) {
            $transaction = Transaction::where('ref', $ref)->lockForUpdate()->first();

            if (!$transaction) {
                return null;
            }

            // Avoid double processing
            if ($transaction->status === 'success') {
                return $transaction;
            }

            if ($status === 'success' || $status === 'settlement' || $status === 'paid') {
                $student = Student::where('id', $transaction->student_id)->lockForUpdate()->first();

                // Update balance
                $student->balance += $transaction->amount;
                $student->save();

                // Update transaction
                $transaction->status = 'success';
                $transaction->balance_after = $student->balance;
                $transaction->save();

                // Update payment record
                if ($transaction->payment) {
                    $transaction->payment->update([
                        'status' => 'success',
                        'paid_at' => now(),
                        'raw_payload' => $payload,
                    ]);
                }

                // Send notification to parent
                Notification::create([
                    'user_id' => $student->parent_id,
                    'title' => 'Uang Masuk Berhasil',
                    'body' => "Uang masuk sebesar Rp " . number_format($transaction->amount, 0, ',', '.') . " untuk santri {$student->name} telah berhasil dikonfirmasi.",
                    'transaction_id' => $transaction->id,
                ]);

            } else if (in_array($status, ['failed', 'expire', 'expired', 'cancel', 'deny'])) {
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
