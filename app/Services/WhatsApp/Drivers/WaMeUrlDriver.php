<?php

namespace App\Services\WhatsApp\Drivers;

use App\Models\Transaction;
use App\Services\WhatsApp\WhatsAppServiceInterface;

class WaMeUrlDriver implements WhatsAppServiceInterface
{
    public function formatWithdrawalMessage(Transaction $transaction): string
    {
        $student = $transaction->student;
        $parent = $student->parent;
        $adminName = $transaction->user ? $transaction->user->name : 'Admin Pesantren';
        $formattedAmount = 'Rp ' . number_format($transaction->amount, 0, ',', '.');
        $formattedBalance = 'Rp ' . number_format($transaction->balance_after, 0, ',', '.');
        $dateStr = $transaction->created_at ? $transaction->created_at->translatedFormat('d F Y, H:i') . ' WIB' : now()->format('d/m/Y H:i');

        return "Assalamu'alaikum Wr. Wb. Bpk/Ibu *" . ($parent->name ?? 'Wali Santri') . "*,\n\n"
            . "Pemberitahuan Uang Keluar Santri:\n"
            . "👤 *Nama Santri:* {$student->name} (NIS: {$student->nis})\n"
            . "🏠 *Asrama:* {$student->room}\n"
            . "💸 *Jumlah Keluar:* {$formattedAmount}\n"
            . "📝 *Keperluan:* " . ($transaction->note ?: 'Kebutuhan Santri') . "\n"
            . "📅 *Waktu:* {$dateStr}\n"
            . "👮 *Oleh Admin:* {$adminName}\n"
            . "🔖 *No. Ref:* {$transaction->ref}\n"
            . "💰 *Sisa Saldo Terbaru:* *{$formattedBalance}*\n\n"
            . "Bukti resmi transaksi ini dicatat pada sistem E-Saku Santri Pesantren.\n"
            . "Jazakumullah khair. Wassalamu'alaikum Wr. Wb.";
    }

    public function sendWithdrawalReceipt(Transaction $transaction): array
    {
        $parent = $transaction->student->parent;
        $phone = $parent->phone ?? '';

        // Normalize phone number to international 62 format
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        }

        $message = $this->formatWithdrawalMessage($transaction);
        $encodedMessage = urlencode($message);

        $waUrl = "https://wa.me/{$phone}?text={$encodedMessage}";

        return [
            'type' => 'wa_me_link',
            'phone' => $phone,
            'url' => $waUrl,
            'message' => $message,
        ];
    }
}
