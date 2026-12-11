<?php

namespace App\Services\WhatsApp;

use App\Services\WhatsApp\Drivers\FonnteApiDriver;
use App\Services\WhatsApp\Drivers\WaMeUrlDriver;

class WhatsAppManager
{
    public static function make(?string $driver = null): WhatsAppServiceInterface
    {
        $driver = $driver ?? config('services.whatsapp.driver', env('WA_PROVIDER', 'wa_me'));

        return match (strtolower($driver)) {
            'fonnte' => new FonnteApiDriver(),
            default => new WaMeUrlDriver(),
        };
    }
}
