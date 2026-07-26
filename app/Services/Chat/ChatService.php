<?php

namespace App\Services\Chat;

use App\Services\Embedding\EmbeddingService;
use App\Services\Vector\QdrantService;
use App\Services\Prompt\PromptBuilder;
use App\Services\Chat\CitationBuilder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

/**
 * Class ChatService
 *
 * This service is the core of the backend AI interaction. It processes a user's question,
 * generates a semantic embedding vector, retrieves the top relevant context chunks
 * from the Qdrant database, constructs a retrieval-augmented prompt, and requests
 * a natural language response from Google's Gemini 2.5 Flash model.
 *
 * @package App\Services\Chat
 */
class ChatService
{
    /**
     * @var EmbeddingService
     */
    protected EmbeddingService $embeddingService;

    /**
     * @var QdrantService
     */
    protected QdrantService $qdrantService;

    /**
     * @var PromptBuilder
     */
    protected PromptBuilder $promptBuilder;

    /**
     * @var CitationBuilder
     */
    protected CitationBuilder $citationBuilder;

    /**
     * The Gemini API key.
     *
     * @var string
     */
    protected string $apiKey;

    /**
     * The Gemini chat model name.
     *
     * @var string
     */
    protected string $model;

    /**
     * ChatService constructor.
     *
     * @param EmbeddingService $embeddingService
     * @param QdrantService $qdrantService
     * @param PromptBuilder $promptBuilder
     * @param CitationBuilder $citationBuilder
     */
    public function __construct(
        EmbeddingService $embeddingService,
        QdrantService $qdrantService,
        PromptBuilder $promptBuilder,
        CitationBuilder $citationBuilder
    ) {
        $this->embeddingService = $embeddingService;
        $this->qdrantService = $qdrantService;
        $this->promptBuilder = $promptBuilder;
        $this->citationBuilder = $citationBuilder;
        $this->apiKey = config('services.gemini.key') ?? env('GEMINI_API_KEY', '');
        $this->model = config('services.gemini.model') ?? env('GEMINI_MODEL', 'gemini-flash-latest');
    }

    /**
     * Ask a question and get a retrieval-augmented response along with source citations.
     *
     * @param string $question The question submitted by the user.
     * @param string $collectionName The Qdrant collection to search context from (default: portfolio).
     * @return array Returns an array with the generated response and unique source citations:
     *               [
     *                   'answer' => 'Natural language answer...',
     *                   'sources' => ['about_me.md', 'experience.md']
     *               ]
     * @throws Exception If any part of the RAG pipeline fails.
     */
    public function ask(string $question, string $collectionName = 'portfolio'): array
    {
        // Fail early if Gemini API is not configured.
        if (empty($this->apiKey)) {
            throw new Exception('Gemini API key is not configured. Please set GEMINI_API_KEY in your .env file.');
        }

        try {
            // Step 1: Generate semantic embedding for the user's question.
            $questionVector = $this->embeddingService->generate($question);

            // Step 2: Retrieve the top 5 most similar knowledge chunks from Qdrant.
            $searchResults = $this->qdrantService->search($collectionName, $questionVector, limit: 5);

            // If no relevant context is found, return a default helpful response.
            if (empty($searchResults)) {
                return [
                    'answer' => "I couldn't find any relevant information in my knowledge base. Please feel free to ask Daffa directly!",
                    'sources' => []
                ];
            }

            // Step 3: Extract source file names from the retrieved context chunks.
            $sources = [];
            foreach ($searchResults as $result) {
                $payload = $result['payload'] ?? [];
                $source = $payload['source'] ?? null;
                if ($source) {
                    $sources[] = $source;
                }
            }
            $uniqueSources = array_values(array_unique($sources));

            // Step 4: Build the structured prompt and system instructions using the PromptBuilder class.
            $prompt = $this->promptBuilder->buildPrompt($question, $searchResults);
            $systemInstruction = $this->promptBuilder->getSystemInstruction();

            // Step 5: Call Google Gemini 2.5 Flash model.
            $answer = $this->callGemini($prompt, $systemInstruction);

            // Step 6: Filter citations using CitationBuilder to verify which files were actually referenced.
            $finalSources = $this->citationBuilder->build($answer, $uniqueSources);

            return [
                'answer' => $answer,
                'sources' => $finalSources
            ];

        } catch (Exception $e) {
            Log::error('Error in ChatService RAG pipeline: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Send HTTP request to Google Gemini API.
     *
     * @param string $prompt
     * @param string $systemInstruction
     * @return string
     * @throws Exception
     */
    protected function callGemini(string $prompt, string $systemInstruction): string
    {
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$this->model}:generateContent?key={$this->apiKey}";

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
        ])->post($url, [
            'contents' => [
                [
                    'parts' => [
                        [
                            'text' => $prompt
                        ]
                    ]
                ]
            ],
            'systemInstruction' => [
                'parts' => [
                    [
                        'text' => $systemInstruction
                    ]
                ]
            ],
            'generationConfig' => [
                'temperature' => 0.2, // Low temperature for factual, deterministic replies
                'maxOutputTokens' => 1000
            ]
        ]);

        if ($response->failed()) {
            Log::error('Gemini Chat Generation API Error', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);
            throw new Exception('Failed to generate chat response: ' . $response->body());
        }

        $data = $response->json();

        // Extract the text answer from the standard response JSON structure.
        $textResponse = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;

        if (is_null($textResponse)) {
            throw new Exception('Invalid response format from Gemini Chat API: ' . json_encode($data));
        }

        return trim($textResponse);
    }
}
