<?php

namespace App\Services\Vector;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

/**
 * Class QdrantService
 *
 * This service handles communication with the Qdrant Vector Database REST API.
 * It is responsible for creating vector collections, indexing document vectors
 * (upserting points), and performing semantic vector similarity searches.
 *
 * @package App\Services\Vector
 */
class QdrantService
{
    /**
     * The host URL of the Qdrant instance (e.g. http://localhost:6333).
     *
     * @var string
     */
    protected string $host;

    /**
     * Optional API key for Qdrant (e.g., if using Qdrant Cloud or secured instances).
     *
     * @var string|null
     */
    protected ?string $apiKey;

    /**
     * QdrantService constructor.
     *
     * Loads configurations from Laravel's config or falls back to environment variables.
     */
    public function __construct()
    {
        $this->host = config('services.qdrant.host') ?? env('QDRANT_HOST', 'http://localhost:6333');
        $this->apiKey = config('services.qdrant.api_key') ?? env('QDRANT_API_KEY');
    }

    /**
     * Helper to prepare HTTP requests with necessary headers (e.g. api-key).
     *
     * @return \Illuminate\Http\Client\PendingRequest
     */
    protected function client()
    {
        $client = Http::withHeaders([
            'Content-Type' => 'application/json',
        ]);

        if (!empty($this->apiKey)) {
            $client->withHeaders([
                'api-key' => $this->apiKey,
            ]);
        }

        return $client;
    }

    /**
     * Delete a vector collection in Qdrant.
     *
     * @param string $collectionName The name of the collection to delete.
     * @return bool True if successfully deleted or did not exist.
     * @throws Exception If deletion fails.
     */
    public function deleteCollection(string $collectionName): bool
    {
        $url = "{$this->host}/collections/{$collectionName}";

        try {
            $response = $this->client()->delete($url);

            // 404 means it didn't exist, which is fine.
            if ($response->status() === 404) {
                return true;
            }

            if ($response->failed()) {
                Log::error('Failed to delete Qdrant collection', [
                    'collection' => $collectionName,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                throw new Exception('Qdrant collection deletion failed: ' . $response->body());
            }

            return true;
        } catch (Exception $e) {
            Log::error('Error deleting Qdrant collection: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Create a new vector collection in Qdrant if it doesn't already exist.
     *
     * @param string $collectionName The name of the collection to create.
     * @param int $vectorSize The dimension count of vectors (e.g., 768 for text-embedding-004).
     * @return bool True if successfully created or already exists.
     * @throws Exception If creation fails.
     */
    public function createCollection(string $collectionName, int $vectorSize = 768): bool
    {
        $url = "{$this->host}/collections/{$collectionName}";

        try {
            // First check if collection already exists to avoid overwriting.
            $checkResponse = $this->client()->get($url);
            if ($checkResponse->successful()) {
                return true;
            }

            // Create the collection using Cosine distance metric.
            $response = $this->client()->put($url, [
                'vectors' => [
                    'size' => $vectorSize,
                    'distance' => 'Cosine',
                ],
            ]);

            if ($response->failed()) {
                Log::error('Failed to create Qdrant collection', [
                    'collection' => $collectionName,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                throw new Exception('Qdrant collection creation failed: ' . $response->body());
            }

            return true;

        } catch (Exception $e) {
            Log::error('Error creating Qdrant collection: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Index (upsert) vector points into a Qdrant collection.
     *
     * @param string $collectionName The collection to write to.
     * @param array $points An array of formatted points:
     *                      [
     *                          [
     *                              'id' => 'string-or-uuid-or-integer',
     *                              'vector' => [0.1, 0.2, ...],
     *                              'payload' => ['content' => 'chunk text', 'source' => 'about_me.md']
     *                          ],
     *                          ...
     *                      ]
     * @return bool True if indexing succeeded.
     * @throws Exception If upsert fails.
     */
    public function upsertPoints(string $collectionName, array $points): bool
    {
        $url = "{$this->host}/collections/{$collectionName}/points";

        try {
            $response = $this->client()->put($url, [
                'points' => $points,
            ]);

            if ($response->failed()) {
                Log::error('Failed to upsert points to Qdrant', [
                    'collection' => $collectionName,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                throw new Exception('Qdrant points upsert failed: ' . $response->body());
            }

            return true;

        } catch (Exception $e) {
            Log::error('Error upserting points to Qdrant: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Search for the most semantically similar vectors in a collection.
     *
     * @param string $collectionName The collection to search in.
     * @param array $vector The search query vector (e.g. generated from the user's question).
     * @param int $limit The maximum number of matches to return (default: 5).
     * @return array The list of matching points, containing id, score, and payload.
     * @throws Exception If the search fails.
     */
    public function search(string $collectionName, array $vector, int $limit = 5): array
    {
        $url = "{$this->host}/collections/{$collectionName}/points/search";

        try {
            $response = $this->client()->post($url, [
                'vector' => $vector,
                'limit' => $limit,
                'with_payload' => true, // Ensure raw text and source metadata are returned
            ]);

            if ($response->failed()) {
                Log::error('Failed to search in Qdrant', [
                    'collection' => $collectionName,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                throw new Exception('Qdrant search failed: ' . $response->body());
            }

            $data = $response->json();

            if (!isset($data['result'])) {
                throw new Exception('Invalid search result response structure from Qdrant: ' . json_encode($data));
            }

            return $data['result'];

        } catch (Exception $e) {
            Log::error('Error searching Qdrant: ' . $e->getMessage());
            throw $e;
        }
    }
}
