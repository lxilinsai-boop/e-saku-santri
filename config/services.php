<?php

return [

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'payment' => [
        'driver' => env('PAYMENT_GATEWAY_DRIVER', 'mock'),
        'mock_secret' => env('MOCK_PAYMENT_SECRET', 'mock_sandbox_secret_2026'),
        'manual_bank_account' => env('MANUAL_BANK_ACCOUNT', 'DANA 085174259743 a.n. Pengurus E-Saku'),
    ],

    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY', 'SB-Mid-server-xxxx'),
        'is_production' => env('MIDTRANS_IS_PRODUCTION', false),
    ],

    'xendit' => [
        'secret_key' => env('XENDIT_SECRET_KEY', 'xnd_development_xxxx'),
        'webhook_token' => env('XENDIT_WEBHOOK_TOKEN', 'xnd_webhook_token_xxxx'),
    ],

    'whatsapp' => [
        'driver' => env('WA_PROVIDER', 'wa_me'),
        'fonnte_api_key' => env('FONNTE_API_KEY', ''),
    ],

];
