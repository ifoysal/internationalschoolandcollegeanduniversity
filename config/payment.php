<?php

/*
|--------------------------------------------------------------------------
| Payment gateway drivers
|--------------------------------------------------------------------------
|
| Each driver reads its credentials from the environment. `mode` selects
| sandbox vs production base URLs. Drivers may additionally be enabled /
| disabled and overridden per deployment via the payment_gateways table
| (admin UI), but secrets always come from .env — never the database.
|
*/

return [

    /*
     * Which gateway PaymentService uses when the caller does not pick one.
     */
    'default' => env('PAYMENT_DEFAULT_GATEWAY', 'sslcommerz'),

    /*
     * Global kill-switch for all online payment initiation.
     */
    'enabled' => env('PAYMENTS_ENABLED', true),

    /*
     * How long an initiated transaction stays payable before expiry.
     */
    'session_ttl_minutes' => (int) env('PAYMENT_SESSION_TTL', 30),

    'http_timeout' => (int) env('PAYMENT_HTTP_TIMEOUT', 20),

    'gateways' => [

        'bkash' => [
            'driver' => 'bkash',
            'label' => 'bKash',
            'mode' => env('BKASH_MODE', 'sandbox'), // sandbox|production
            'app_key' => env('BKASH_APP_KEY'),
            'app_secret' => env('BKASH_APP_SECRET'),
            'username' => env('BKASH_USERNAME'),
            'password' => env('BKASH_PASSWORD'),
            'sandbox_url' => env('BKASH_SANDBOX_URL', 'https://tokenized.sandbox.bka.sh/v1.1'),
            'production_url' => env('BKASH_PRODUCTION_URL', 'https://tokenized.pay.bka.sh/v1.1'),
            'callback_url' => env('APP_URL').'/payments/callback/bkash',
        ],

        'nagad' => [
            'driver' => 'nagad',
            'label' => 'Nagad',
            'mode' => env('NAGAD_MODE', 'sandbox'),
            'merchant_id' => env('NAGAD_MERCHANT_ID'),
            'merchant_number' => env('NAGAD_MERCHANT_NUMBER'),
            'merchant_private_key' => env('NAGAD_MERCHANT_PRIVATE_KEY'),
            'pg_public_key' => env('NAGAD_PG_PUBLIC_KEY'),
            'sandbox_url' => env('NAGAD_SANDBOX_URL', 'https://sandbox.mynagad.com:10080/remote-payment-gateway-1.0/api/dfs'),
            'production_url' => env('NAGAD_PRODUCTION_URL', 'https://api.mynagad.com/api/dfs'),
            'callback_url' => env('APP_URL').'/payments/callback/nagad',
        ],

        'rocket' => [
            'driver' => 'rocket',
            'label' => 'Rocket',
            'mode' => env('ROCKET_MODE', 'sandbox'),
            'merchant_id' => env('ROCKET_MERCHANT_ID'),
            'api_key' => env('ROCKET_API_KEY'),
            'api_secret' => env('ROCKET_API_SECRET'),
            'sandbox_url' => env('ROCKET_SANDBOX_URL', 'https://sandbox.rocket.com.bd/api'),
            'production_url' => env('ROCKET_PRODUCTION_URL', 'https://api.rocket.com.bd/api'),
            'callback_url' => env('APP_URL').'/payments/callback/rocket',
        ],

        'sslcommerz' => [
            'driver' => 'sslcommerz',
            'label' => 'SSLCommerz',
            'mode' => env('SSLCOMMERZ_MODE', 'sandbox'),
            'store_id' => env('SSLCOMMERZ_STORE_ID'),
            'store_password' => env('SSLCOMMERZ_STORE_PASSWORD'),
            'sandbox_url' => env('SSLCOMMERZ_SANDBOX_URL', 'https://sandbox.sslcommerz.com'),
            'production_url' => env('SSLCOMMERZ_PRODUCTION_URL', 'https://securepay.sslcommerz.com'),
            'callback_url' => env('APP_URL').'/payments/callback/sslcommerz',
            'success_url' => env('APP_URL').'/payments/callback/sslcommerz?status=success',
            'fail_url' => env('APP_URL').'/payments/callback/sslcommerz?status=fail',
            'cancel_url' => env('APP_URL').'/payments/callback/sslcommerz?status=cancel',
        ],

        'aamarpay' => [
            'driver' => 'aamarpay',
            'label' => 'aamarPay',
            'mode' => env('AAMARPAY_MODE', 'sandbox'),
            'store_id' => env('AAMARPAY_STORE_ID'),
            'signature_key' => env('AAMARPAY_SIGNATURE_KEY'),
            'sandbox_url' => env('AAMARPAY_SANDBOX_URL', 'https://sandbox.aamarpay.com'),
            'production_url' => env('AAMARPAY_PRODUCTION_URL', 'https://secure.aamarpay.com'),
            'callback_url' => env('APP_URL').'/payments/callback/aamarpay',
            'success_url' => env('APP_URL').'/payments/callback/aamarpay?status=success',
            'fail_url' => env('APP_URL').'/payments/callback/aamarpay?status=fail',
            'cancel_url' => env('APP_URL').'/payments/callback/aamarpay?status=cancel',
        ],

        'zinipay' => [
            'driver' => 'zinipay',
            'label' => 'ZiniPay',
            'mode' => env('ZINIPAY_MODE', 'sandbox'),
            'public_key' => env('ZINIPAY_PUBLIC_KEY'),
            'secret_key' => env('ZINIPAY_SECRET'),
            'sandbox_url' => env('ZINIPAY_SANDBOX_URL', 'https://api.zinipay.com.bd/api/v1'),
            'production_url' => env('ZINIPAY_PRODUCTION_URL', 'https://api.zinipay.com.bd/api/v1'),
            'callback_url' => env('APP_URL').'/payments/callback/zinipay',
        ],

        'uddoktapay' => [
            'driver' => 'uddoktapay',
            'label' => 'UddoktaPay',
            'mode' => env('UDDOKTAPAY_MODE', 'sandbox'),
            'api_key' => env('UDDOKTAPAY_API_KEY'),
            'sandbox_url' => env('UDDOKTAPAY_SANDBOX_URL', 'https://sandbox.uddoktapay.com/api'),
            'production_url' => env('UDDOKTAPAY_PRODUCTION_URL', 'https://api.uddoktapay.com/api'),
            'callback_url' => env('APP_URL').'/payments/callback/uddoktapay',
        ],
    ],

];
