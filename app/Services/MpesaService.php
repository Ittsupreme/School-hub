<?php

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;

class MpesaService
{
    private Client $client;
    private string $baseUrl;
    private string $consumerKey;
    private string $consumerSecret;
    private string $shortcode;
    private string $passkey;

    public function __construct()
    {
        $this->baseUrl = config('mpesa.env') === 'production'
            ? 'https://api.safaricom.co.ke'
            : 'https://sandbox.safaricom.co.ke';

        $this->consumerKey = config('mpesa.consumer_key');
        $this->consumerSecret = config('mpesa.consumer_secret');
        $this->shortcode = config('mpesa.shortcode');
        $this->passkey = config('mpesa.passkey');

        $this->client = new Client(['base_uri' => $this->baseUrl, 'timeout' => 30]);
    }

    /**
     * Get OAuth access token from Daraja.
     */
    public function getAccessToken(): string
    {
        $credentials = base64_encode("{$this->consumerKey}:{$this->consumerSecret}");

        $response = $this->client->get('/oauth/v1/generate?grant_type=client_credentials', [
            'headers' => ['Authorization' => "Basic {$credentials}"],
        ]);

        $data = json_decode($response->getBody()->getContents(), true);
        return $data['access_token'];
    }

    /**
     * Initiate STK Push (Lipa Na M-Pesa Online).
     * Used when a student purchases a product.
     */
    public function stkPush(string $phone, float $amount, string $orderId): array
    {
        $token = $this->getAccessToken();
        $timestamp = now()->format('YmdHis');
        $password = base64_encode($this->shortcode . $this->passkey . $timestamp);
        $phone = $this->formatPhone($phone);

        try {
            $response = $this->client->post('/mpesa/stkpush/v1/processrequest', [
                'headers' => [
                    'Authorization' => "Bearer {$token}",
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'BusinessShortCode' => $this->shortcode,
                    'Password' => $password,
                    'Timestamp' => $timestamp,
                    'TransactionType' => 'CustomerPayBillOnline',
                    'Amount' => (int) ceil($amount),
                    'PartyA' => $phone,
                    'PartyB' => $this->shortcode,
                    'PhoneNumber' => $phone,
                    'CallBackURL' => config('mpesa.callback_url'),
                    'AccountReference' => "ORDER-{$orderId}",
                    'TransactionDesc' => "SchoolHub Order #{$orderId}",
                ],
            ]);

            return json_decode($response->getBody()->getContents(), true);
        } catch (GuzzleException $e) {
            Log::error('M-Pesa STK Push failed', ['error' => $e->getMessage(), 'order' => $orderId]);
            throw $e;
        }
    }

    /**
     * Business-to-Customer transfer for payouts.
     */
    public function b2cTransfer(string $phone, float $amount, string $remarks, string $payoutId): array
    {
        $token = $this->getAccessToken();
        $phone = $this->formatPhone($phone);

        try {
            $response = $this->client->post('/mpesa/b2c/v3/paymentrequest', [
                'headers' => [
                    'Authorization' => "Bearer {$token}",
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'OriginatorConversationID' => "PAYOUT-{$payoutId}-" . uniqid(),
                    'InitiatorName' => config('mpesa.initiator_name', 'testapi'),
                    'SecurityCredential' => config('mpesa.security_credential'),
                    'CommandID' => 'BusinessPayment',
                    'Amount' => (int) ceil($amount),
                    'PartyA' => $this->shortcode,
                    'PartyB' => $phone,
                    'Remarks' => $remarks,
                    'QueueTimeOutURL' => config('mpesa.b2c_callback_url'),
                    'ResultURL' => config('mpesa.b2c_callback_url'),
                    'Occasion' => "SchoolHub Payout #{$payoutId}",
                ],
            ]);

            return json_decode($response->getBody()->getContents(), true);
        } catch (GuzzleException $e) {
            Log::error('M-Pesa B2C failed', ['error' => $e->getMessage(), 'payout' => $payoutId]);
            throw $e;
        }
    }

    /**
     * Query STK push transaction status.
     */
    public function queryTransactionStatus(string $checkoutRequestId): array
    {
        $token = $this->getAccessToken();
        $timestamp = now()->format('YmdHis');
        $password = base64_encode($this->shortcode . $this->passkey . $timestamp);

        $response = $this->client->post('/mpesa/stkpushquery/v1/query', [
            'headers' => [
                'Authorization' => "Bearer {$token}",
                'Content-Type' => 'application/json',
            ],
            'json' => [
                'BusinessShortCode' => $this->shortcode,
                'Password' => $password,
                'Timestamp' => $timestamp,
                'CheckoutRequestID' => $checkoutRequestId,
            ],
        ]);

        return json_decode($response->getBody()->getContents(), true);
    }

    /**
     * Format phone to 254XXXXXXXXX format.
     */
    private function formatPhone(string $phone): string
    {
        $phone = preg_replace('/\D/', '', $phone);
        if (str_starts_with($phone, '0')) {
            $phone = '254' . substr($phone, 1);
        } elseif (str_starts_with($phone, '+')) {
            $phone = ltrim($phone, '+');
        }
        return $phone;
    }
}
