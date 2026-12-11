<?php

namespace App\Services\Payment;

use App\Services\Payment\Drivers\ManualPaymentDriver;
use App\Services\Payment\Drivers\MidtransPaymentDriver;
use App\Services\Payment\Drivers\MockPaymentDriver;
use App\Services\Payment\Drivers\XenditPaymentDriver;
use InvalidArgumentException;

class PaymentManager
{
    public static function make(?string $driver = null): PaymentServiceInterface
    {
        $driver = $driver ?? config('services.payment.driver', env('PAYMENT_GATEWAY_DRIVER', 'mock'));

        return match (strtolower($driver)) {
            'mock' => new MockPaymentDriver(),
            'midtrans' => new MidtransPaymentDriver(),
            'xendit' => new XenditPaymentDriver(),
            'manual' => new ManualPaymentDriver(),
            default => throw new InvalidArgumentException("Unsupported payment driver [{$driver}]."),
        };
    }
}
