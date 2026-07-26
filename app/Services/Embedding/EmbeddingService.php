<?php

namespace App\Services\Embedding;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

/**
 * Class EmbeddingService
 *
 * This service handles generating vector embeddings using the Google Gemini AI API.
 *
 * Specifically, it utilizes the 'text-embedding-004' model:
 * - What it is: Google's state-of-the-art text embedding model.
 * - What it is for: Converting text (words, sentences, paragraphs) into a fixed list
 *   of 768 floating-point numbers (a vector). It does not write chat responses; it only
 *   mathematically represents the semantic meaning of the text.
 * - Why we need it: By converting both the knowledge base markdown chunks and the user's
 *   questions into vectors, we can compare them mathematically to find the closest matches.
 *   This is the core foundation of our Semantic Search / RAG pipeline.
 *
 * @package App\Services\Embedding
 */
class EmbeddingService
{
    /**
     * The API key for Google Gemini.
     *
     * @var string
     */
    protected string $apiKey;

    /**
     * The model name used for generating embeddings.
     *
     * @var string
     */
    protected string $model;

    /**
     * EmbeddingService constructor.
     * 
     * Loads the Gemini API key from Laravel's configuration, falling back to 
     * the GEMINI_API_KEY environment variable.
     */
    public function __construct()
    {
        $this->apiKey = config('services.gemini.key') ?? env('GEMINI_API_KEY', '');
        $this->model = 'gemini-embedding-001';
    }

    /**
     * Generate a vector embedding for a single text string.
     * Useful for embedding user search queries or questions at runtime.
     *
     * @param string $text The text content to convert to an embedding.
     * @return array The resulting embedding vector (array of floats).
     * @throws Exception If the API request fails or the API key is missing.
     */
    public function generate(string $text): array
    {
        // Fail early if the API key is not configured.
        if (empty($this->apiKey)) {
            throw new Exception('Gemini API key is not configured. Please set GEMINI_API_KEY in your .env file.');
        }

        // Build the Google Gemini embedding endpoint URL.
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$this->model}:embedContent?key={$this->apiKey}";

        try {
            // Send request to Gemini API.
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post($url, [
                'content' => [
                    'parts' => [
                        [
                            'text' => $text
                        ]
                    ]
                ],
                'outputDimensionality' => 768
            ]);

            // Handle API failure responses.
            if ($response->failed()) {
                Log::error('Gemini Embedding API Error', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                throw new Exception('Failed to generate embedding: ' . $response->body());
            }

            $data = $response->json();

            // Validate that the returned payload contains the expected embedding values.
            if (!isset($data['embedding']['values'])) {
                throw new Exception('Invalid response structure from Gemini API: ' . json_encode($data));
            }

            return $data['embedding']['values'];

        } catch (Exception $e) {
            Log::error('Error calling Gemini Embedding API: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Generate vector embeddings for multiple text strings in a single batch request.
     * Recommended when bulk indexing markdown file chunks to minimize network requests.
     *
     * @param array $texts An array of strings to convert.
     * @return array An array of embedding vectors.
     * @throws Exception If the API request fails or the API key is missing.
     */
    public function generateBatch(array $texts): array
    {
        // Fail early if the API key is not configured.
        if (empty($this->apiKey)) {
            throw new Exception('Gemini API key is not configured. Please set GEMINI_API_KEY in your .env file.');
        }

        // Build the Google Gemini batch embedding endpoint URL.
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$this->model}:batchEmbedContents?key={$this->apiKey}";

        // Map the text array to the required Google API request format.
        $requests = array_map(function ($text) {
            return [
                'model' => "models/{$this->model}",
                'content' => [
                    'parts' => [
                        [
                            'text' => $text
                        ]
                    ]
                ],
                'outputDimensionality' => 768
            ];
        }, $texts);

        try {
            // Send the batch request.
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post($url, [
                'requests' => $requests
            ]);

            // Handle batch API failure responses.
            if ($response->failed()) {
                Log::error('Gemini Batch Embedding API Error', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                throw new Exception('Failed to generate batch embeddings: ' . $response->body());
            }

            $data = $response->json();

            // Validate the batch response payload structure.
            if (!isset($data['embeddings'])) {
                throw new Exception('Invalid response structure from Gemini Batch API: ' . json_encode($data));
            }

            // Extract only the vector values array for each embedded item.
            return array_map(function ($embeddingItem) {
                return $embeddingItem['values'];
            }, $data['embeddings']);

        } catch (Exception $e) {
            Log::error('Error calling Gemini Batch Embedding API: ' . $e->getMessage());
            throw $e;
        }
    }
}
