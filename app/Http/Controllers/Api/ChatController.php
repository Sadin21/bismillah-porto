<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Chat\ChatService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Exception;

/**
 * Class ChatController
 *
 * This controller handles HTTP endpoints for the AI Chat assistant.
 *
 * @package App\Http\Controllers\Api
 */
class ChatController extends Controller
{
    /**
     * @var ChatService
     */
    protected ChatService $chatService;

    /**
     * ChatController constructor.
     *
     * @param ChatService $chatService
     */
    public function __construct(ChatService $chatService)
    {
        $this->chatService = $chatService;
    }

    /**
     * Handle incoming chat message request.
     * POST /api/chat
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function chat(Request $request): JsonResponse
    {
        // Validate request structure.
        $request->validate([
            'message' => 'required|string|max:5000',
        ]);

        $message = $request->input('message');

        try {
            Log::info('Processing chat message', ['message' => $message]);

            // Call ChatService to run the RAG pipeline.
            $result = $this->chatService->ask($message);

            // Return flat JSON structure as specified in MVP requirements.
            return response()->json([
                'answer' => $result['answer'],
                'sources' => $result['sources'],
            ]);

        } catch (Exception $e) {
            Log::error('Chat endpoint execution failed', ['error' => $e->getMessage()]);

            return response()->json([
                'error' => 'An error occurred while processing your request.',
                'details' => $e->getMessage()
            ], 500);
        }
    }
}
