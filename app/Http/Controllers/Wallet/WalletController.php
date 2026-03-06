<?php

namespace App\Http\Controllers\Wallet;

use App\Http\Controllers\Controller;
use App\Models\PayoutRequest;
use App\Services\MpesaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function __construct(private MpesaService $mpesa) {}

    /**
     * Get wallet balance and summary.
     */
    public function balance(Request $request): JsonResponse
    {
        $student = $request->user()->student;

        if (!$student || !$student->wallet) {
            return response()->json(['message' => 'Wallet not found.'], 404);
        }

        return response()->json([
            'wallet' => $student->wallet,
            'student_number' => $student->student_number,
        ]);
    }

    /**
     * Paginated transaction history with optional filter.
     */
    public function transactions(Request $request): JsonResponse
    {
        $student = $request->user()->student;

        if (!$student || !$student->wallet) {
            return response()->json(['message' => 'Wallet not found.'], 404);
        }

        $query = $student->wallet->transactions()->latest();

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $transactions = $query->paginate(15);

        return response()->json($transactions);
    }

    /**
     * Request a payout — triggers M-Pesa B2C transfer.
     */
    public function requestPayout(Request $request): JsonResponse
    {
        $student = $request->user()->student;

        if (!$student || !$student->wallet) {
            return response()->json(['message' => 'Wallet not found.'], 404);
        }

        $request->validate([
            'amount' => 'required|numeric|min:10',
            'phone' => 'required|string',
        ]);

        $wallet = $student->wallet;

        if ($request->amount > $wallet->balance) {
            return response()->json(['message' => 'Insufficient balance.'], 422);
        }

        // Create payout request record
        $payout = PayoutRequest::create([
            'student_id' => $student->id,
            'amount' => $request->amount,
            'phone' => $request->phone,
            'status' => 'processing',
        ]);

        // Reserve funds immediately
        $wallet->decrement('balance', $request->amount);
        $wallet->increment('pending_payout', $request->amount);

        try {
            $b2cResponse = $this->mpesa->b2cTransfer(
                $request->phone,
                $request->amount,
                "SchoolHub Payout for {$student->user->name}",
                $payout->id
            );

            $conversationId = $b2cResponse['ConversationID'] ?? null;
            $originatorId = $b2cResponse['OriginatorConversationID'] ?? null;

            $payout->update([
                'mpesa_conversation_id' => $conversationId,
                'mpesa_originator_id' => $originatorId,
            ]);

            return response()->json([
                'message' => 'Payout initiated. Funds will arrive shortly.',
                'payout_id' => $payout->id,
                'amount' => $request->amount,
            ], 202);
        } catch (\Throwable $e) {
            // Reverse fund reservation on failure
            $wallet->increment('balance', $request->amount);
            $wallet->decrement('pending_payout', $request->amount);
            $payout->update(['status' => 'failed', 'failure_reason' => $e->getMessage()]);

            return response()->json(['message' => 'Payout initiation failed. Please try again.'], 500);
        }
    }
}
