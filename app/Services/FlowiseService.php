<?php

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;

class FlowiseService
{
    private Client $client;
    private string $chatflowId;
    private bool $configured;

    public function __construct()
    {
        $apiUrl = config('flowise.api_url', 'http://localhost:3000');
        $this->chatflowId = config('flowise.chatflow_id', '');
        $apiKey = config('flowise.api_key', '');

        $this->configured = !empty($this->chatflowId) && !empty($apiUrl);

        $headers = ['Content-Type' => 'application/json'];
        if ($apiKey) {
            $headers['Authorization'] = "Bearer {$apiKey}";
        }

        $this->client = new Client([
            'base_uri' => rtrim($apiUrl, '/'),
            'timeout' => 60,
            'headers' => $headers,
        ]);
    }

    /**
     * Send a chat message to the Flowise chatflow.
     *
     * @param string $message The user's message
     * @param string $sessionId Unique session ID per user (use student ID)
     * @param array $overrideConfig Optional config overrides for Flowise
     */
    public function sendMessage(string $message, string $sessionId, array $overrideConfig = []): array
    {
        if (!$this->configured) {
            return [
                'text' => 'The AI assistant is not configured yet. Please contact your school administrator.',
                'configured' => false,
            ];
        }

        try {
            $payload = [
                'question' => $message,
                'chatId' => $sessionId,
            ];

            if (!empty($overrideConfig)) {
                $payload['overrideConfig'] = $overrideConfig;
            }

            $response = $this->client->post("/api/v1/prediction/{$this->chatflowId}", [
                'json' => $payload,
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            return [
                'text' => $data['text'] ?? $data['answer'] ?? 'No response from assistant.',
                'configured' => true,
                'session_id' => $sessionId,
            ];
        } catch (GuzzleException $e) {
            Log::error('Flowise sendMessage failed', [
                'session' => $sessionId,
                'error' => $e->getMessage(),
            ]);

            return [
                'text' => 'The assistant is temporarily unavailable. Please try again later.',
                'configured' => true,
                'error' => true,
            ];
        }
    }

    /**
     * Clear chat history for a session.
     */
    public function clearSession(string $sessionId): bool
    {
        if (!$this->configured) {
            return false;
        }

        try {
            $this->client->delete("/api/v1/chatmessage/{$this->chatflowId}", [
                'query' => ['chatId' => $sessionId],
            ]);
            return true;
        } catch (GuzzleException $e) {
            Log::error('Flowise clearSession failed', ['session' => $sessionId]);
            return false;
        }
    }
}
