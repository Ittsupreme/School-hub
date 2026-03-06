<?php

namespace App\Http\Controllers;

use App\Services\FlowiseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatbotController extends Controller
{
    public function __construct(private FlowiseService $flowise) {}

    /**
     * Send a message to the Flowise chatbot and return the response.
     */
    public function message(Request $request): JsonResponse
    {
        $request->validate([
            'message' => 'required|string|max:2000',
        ]);

        $user = $request->user();
        $student = $user->student;

        // Use student ID as session ID for chat context isolation
        $sessionId = 'student-' . ($student?->id ?? $user->id);

        // Build context to help the bot know who's asking
        $context = [
            'studentName' => $user->name,
            'studentNumber' => $student?->student_number,
            'grade' => $student?->grade,
            'sellerLevel' => $student?->seller_level,
            'walletBalance' => $student?->wallet?->balance,
        ];

        $response = $this->flowise->sendMessage(
            $request->message,
            $sessionId,
            $context
        );

        return response()->json([
            'reply' => $response['text'],
            'session_id' => $sessionId,
            'configured' => $response['configured'],
        ]);
    }

    /**
     * Clear the chat history for the current student.
     */
    public function clearHistory(Request $request): JsonResponse
    {
        $user = $request->user();
        $sessionId = 'student-' . ($user->student?->id ?? $user->id);

        $cleared = $this->flowise->clearSession($sessionId);

        return response()->json([
            'message' => $cleared ? 'Chat history cleared.' : 'Nothing to clear.',
        ]);
    }
}
