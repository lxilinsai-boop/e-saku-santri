<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\Payment\PaymentManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    public function handlePaymentWebhook(Request $request): JsonResponse
    {
        $payload = $request->all();
        $headers = $request->headers->all();

        Log::info("Payment Webhook received:", ['payload' => $payload]);

        $gateway = PaymentManager::make();

        if (!$gateway->verifyWebhook($payload, $headers)) {
            Log::warning("Invalid webhook signature received");
            return response()->json(['message' => 'Invalid signature'], 400);
        }

        $transaction = $gateway->processWebhook($payload);

        if (!$transaction) {
            return response()->json(['message' => 'Transaction not found or unprocessable'], 404);
        }

        return response()->json([
            'message' => 'Webhook processed successfully',
            'ref' => $transaction->ref,
            'status' => $transaction->status,
            'balance_after' => $transaction->balance_after,
        ]);
    }

    /**
     * Helper for sandbox mode to simulate payment completion via button in UI
     */
    public function triggerMockPayment(Request $request): JsonResponse
    {
        $ref = $request->input('ref');
        if (!$ref) {
            return response()->json(['message' => 'Reference code (ref) is required'], 422);
        }

        $transaction = Transaction::where('ref', $ref)->first();
        if (!$transaction) {
            return response()->json(['message' => 'Transaction not found'], 404);
        }

        $gateway = PaymentManager::make('mock');
        $processed = $gateway->processWebhook([
            'order_id' => $ref,
            'status' => 'success',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pembayaran berhasil disimulasikan! Saldo santri telah bertambah.',
            'transaction' => $processed,
        ]);
    }
}
