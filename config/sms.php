<?php

/*
|--------------------------------------------------------------------------
| SMS provider drivers
|--------------------------------------------------------------------------
|
| SMS_PROVIDER selects the active driver. Credentials come from .env only.
| Drivers are swappable without touching business logic — SmsService always
| talks to the SmsProvider contract.
|
*/

return [

    'default' => env('SMS_PROVIDER', 'bulksmsbd'),

    'enabled' => env('SMS_ENABLED', true),

    'http_timeout' => (int) env('SMS_HTTP_TIMEOUT', 15),

    'providers' => [

        'bulksmsbd' => [
            'driver' => 'bulksmsbd',
            'label' => 'BulkSMSBD',
            'api_key' => env('BULKSMSBD_API_KEY'),
            'sender_id' => env('BULKSMSBD_SENDER_ID', 'NothiBazr'),
            'base_url' => env('BULKSMSBD_BASE_URL', 'https://bulksmsbd.net/api'),
        ],

        'alphasms' => [
            'driver' => 'alphasms',
            'label' => 'AlphaSMS',
            'api_key' => env('ALPHASMS_API_KEY'),
            'app_name' => env('ALPHASMS_APP_NAME'),
            'base_url' => env('ALPHASMS_BASE_URL', 'https://api.alphasms.com.bd/v2'),
        ],
    ],

];
