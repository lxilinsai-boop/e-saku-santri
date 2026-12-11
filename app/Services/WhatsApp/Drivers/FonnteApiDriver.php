<?php

namespace App\Services\WhatsApp\Drivers;

use App\Models\Transaction;
use App\Services\WhatsApp\WhatsAppServiceInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FonnteApiDriver implements WhatsAppServiceInterface
{
    protected string $apiKey;

    public function __construct()
    {
        $this->apiKey = config('services.whatsapp.fonnte_api_key', env('FONNTE_API_KEY', ''));
    }

    public function formatWithdrawalMessage(Transaction $transaction): string
    {
        $waMe = new WaMeUrlDriver();
        return $waMe->formatWithdrawalMessage($transaction);
    }

    public function sendWithdrawalReceipt(Transaction $transaction): array
    {
        $parent = $transaction->student->parent;
        $phone = $parent->phone ?? '';

        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        }

        $message = $this->formatWithdrawalMessage($transaction);

        if (empty($this->apiKey)) {
            // Fallback to wa.me URL if API key not configured
            $waMe = new WaMeUrlDriver();
            return $waMe->sendWithdrawalReceipt($transaction);
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => $this->apiKey,
            ])->post('https://api.fonnte.com/send', [
                'target' => $phone,
                'message' => $message,
            ]);

            return [
                'type' => 'api_send',
                'success' => $response->successful(),
                'phone' => $phone,
                'response' => $response->json(),
            ];
        } catch (\Exception $e) {
            Log::error("Fonnte API WhatsApp send failed: " . $e->getMessage());

            $waMe = new WaMeUrlDriver();
            return $waMe->sendWithdrawalReceipt($transaction);
        }
    }
}
