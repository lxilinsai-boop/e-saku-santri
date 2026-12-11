<?php

namespace App\Services\Payment\Drivers;

use App\Models\Notification;
use App\Models\Payment;
use App\Models\Student;
use App\Models\Transaction;
use App\Services\Payment\PaymentServiceInterface;
use Illuminate\Support\Facades\DB;

class ManualPaymentDriver implements PaymentServiceInterface
{
    public function createPayment(Transaction $transaction, string $method): Payment
    {
        $bankInfo = config('services.payment.manual_bank_account', 'DANA 085174259743 a.n. Pengurus E-Saku');

        return Payment::create([
            'transaction_id' => $transaction->id,
            'provider' => 'manual',
            'provider_ref' => 'MANUAL-' . $transaction->ref,
            'amount' => $transaction->amount,
            'status' => 'pending',
            'payment_code' => $bankInfo,
            'expires_at' => now()->addDays(2),
            'raw_payload' => [
                'type' => 'manual_transfer',
                'bank_account' => $bankInfo,
            ],
        ]);
    }

    public function verifyWebhook(array $payload, array $headers = []): bool
    {
        return true;
    }

    public function processWebhook(array $payload): ?Transaction
    {
        return null;
    }

    /**
     * Admin manual approval helper
     */
    public function approveManualPayment(Transaction $transaction, int $adminUserId): Transaction
    {
        return DB::transaction(function () use ($transaction, $adminUserId) {
            $transaction = Transaction::where('id', $transaction->id)->lockForUpdate()->first();

            if ($transaction->status === 'success') {
                return $transaction;
            }

            $student = Student::where('id', $transaction->student_id)->lockForUpdate()->first();
            $student->balance += $transaction->amount;
            $student->save();

            $transaction->status = 'success';
            $transaction->balance_after = $student->balance;
            $transaction->user_id = $adminUserId; // record admin who approved
            $transaction->save();

            if ($transaction->payment) {
                $transaction->payment->update([
                    'status' => 'success',
                    'paid_at' => now(),
                ]);
            }

            Notification::create([
                'user_id' => $student->parent_id,
                'title' => 'Transfer Manual Disetujui',
                'body' => "Uang masuk Rp " . number_format($transaction->amount, 0, ',', '.') . " untuk {$student->name} telah diverifikasi dan masuk ke saldo.",
                'transaction_id' => $transaction->id,
            ]);

            return $transaction;
        });
    }

    /**
     * Admin manual rejection helper
     */
    public function rejectManualPayment(Transaction $transaction, string $reason = ''): Transaction
    {
        return DB::transaction(function () use ($transaction, $reason) {
            $transaction = Transaction::where('id', $transaction->id)->lockForUpdate()->first();
            $transaction->status = 'failed';
            $transaction->note = $reason ? "Ditolak: {$reason}" : 'Bukti transfer tidak valid/ditolak admin';
            $transaction->save();

            if ($transaction->payment) {
                $transaction->payment->update([
                    'status' => 'failed',
                ]);
            }

            $student = Student::find($transaction->student_id);
            if ($student) {
                Notification::create([
                    'user_id' => $student->parent_id,
                    'title' => 'Transfer Manual Ditolak',
                    'body' => "Pengajuan top up Rp " . number_format($transaction->amount, 0, ',', '.') . " ditolak: " . ($reason ?: 'Bukti tidak sesuai'),
                    'transaction_id' => $transaction->id,
                ]);
            }

            return $transaction;
        });
    }
}
