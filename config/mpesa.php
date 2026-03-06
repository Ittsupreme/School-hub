<?php

return [
    /*
    |--------------------------------------------------------------------------
    | M-Pesa Daraja API Configuration
    |--------------------------------------------------------------------------
    | Sandbox base URL: https://sandbox.safaricom.co.ke
    | Production base URL: https://api.safaricom.co.ke
    */

    'env' => env('MPESA_ENV', 'sandbox'),

    'consumer_key' => env('MPESA_CONSUMER_KEY'),
    'consumer_secret' => env('MPESA_CONSUMER_SECRET'),

    // Business shortcode (till or paybill number)
    'shortcode' => env('MPESA_SHORTCODE', '174379'),

    // Lipa Na M-Pesa Online passkey
    'passkey' => env('MPESA_PASSKEY'),

    // STK Push callback URL (must be HTTPS — use ngrok for local testing)
    'callback_url' => env('MPESA_CALLBACK_URL'),

    // B2C (payout) callback URL
    'b2c_callback_url' => env('MPESA_B2C_CALLBACK_URL'),

    // B2C initiator name and security credential (for production payouts)
    'initiator_name' => env('MPESA_INITIATOR_NAME', 'testapi'),
    'security_credential' => env('MPESA_SECURITY_CREDENTIAL'),
];
