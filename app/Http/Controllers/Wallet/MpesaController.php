<?php

namespace App\Http\Controllers\Wallet;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PayoutRequest;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MpesaController extends Controller
{
    /**
     * Daraja STK Push callback — called when buyer completes/fails payment.
     */
    public function stkCallback(Request $request): JsonResponse
    {
        $body = $request->input('Body.stkCallback');

        Log::info('M-Pesa STK Callback received', ['body' => $body]);

        if (!$body) {
            return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
        }

        $resultCode = $body['ResultCode'];
        $checkoutRequestId = $body['CheckoutRequestID'];

        $order = Order::where('mpesa_checkout_id', $checkoutRequestId)->first();

        if (!$order) {
            Log::warning('STK callback: order not found', ['checkout_id' => $checkoutRequestId]);
            return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
        }

        if ($resultCode === 0) {
            // Payment successful
            $items = collect($body['CallbackMetadata']['Item'] ?? []);
            $mpesaReceipt = $items->firstWhere('Name', 'MpesaReceiptNumber')['Value'] ?? null;

            $order->update([
                'status' => 'completed',
                'mpesa_receipt' => $mpesaReceipt,
            ]);

            // Credit the seller's wallet
            $seller = $order->seller;
            $product = $order->product;

            if ($seller && $seller->wallet) {
                $seller->wallet->credit(
                    $order->total_amount,
                    "Sale: {$product->name} x{$order->quantity}",
                    $mpesaReceipt
                );
            }

            // Update product sold count and seller stats
            $product->increment('sold_count', $order->quantity);
            $seller->increment('total_sales', $order->quantity);
            $seller->recalculateLevel();

            Log::info('Order completed', ['order' => $order->id, 'receipt' => $mpesaReceipt]);
        } else {
            // Payment failed — restore stock
            $order->update(['status' => 'failed']);
            $product = $order->product;
            $product->increment('stock', $order->quantity);
            $product->refreshStatus();

            Log::info('Order failed', ['order' => $order->id, 'code' => $resultCode]);
        }

        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
    }

    /**
     * Daraja B2C callback — called when payout succeeds or fails.
     */
    public function b2cCallback(Request $request): JsonResponse
    {
        $result = $request->input('Result');

        Log::info('M-Pesa B2C Callback received', ['result' => $result]);

        if (!$result) {
            return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
        }

        $resultCode = $result['ResultCode'];
        $conversationId = $result['ConversationID'] ?? null;
        $originatorConversationId = $result['OriginatorConversationID'] ?? null;

        $payout = PayoutRequest::where('mpesa_conversation_id', $conversationId)
            ->orWhere('mpesa_originator_id', $originatorConversationId)
            ->first();

        if (!$payout) {
            Log::warning('B2C callback: payout not found', ['conversation_id' => $conversationId]);
            return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
        }

        if ($resultCode === 0) {
            // Payout successful
            $parameters = collect($result['ResultParameters']['ResultParameter'] ?? []);
            $receipt = $parameters->firstWhere('Key', 'TransactionReceipt')['Value'] ?? null;

            $payout->update([
                'status' => 'completed',
                'mpesa_receipt' => $receipt,
                'processed_at' => now(),
            ]);

            $wallet = $payout->student->wallet;
            if ($wallet) {
                $wallet->decrement('pending_payout', $payout->amount);
                $wallet->increment('total_spent', $payout->amount);
                // Record debit transaction
                $wallet->transactions()->create([
                    'type' => 'debit',
                    'amount' => $payout->amount,
                    'description' => 'Payout to M-Pesa',
                    'reference' => 'PAYOUT-' . strtoupper(uniqid()),
                    'mpesa_reference' => $receipt,
                    'status' => 'completed',
                ]);
            }
        } else {
            // Payout failed — return funds to balance
            $payout->update([
                'status' => 'failed',
                'failure_reason' => $result['ResultDesc'] ?? 'Unknown error',
                'processed_at' => now(),
            ]);

            $wallet = $payout->student->wallet;
            if ($wallet) {
                $wallet->increment('balance', $payout->amount);
                $wallet->decrement('pending_payout', $payout->amount);
            }
        }

        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
    }
}
