<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Knowledge\MarkdownLoader;
use App\Services\Embedding\EmbeddingService;
use App\Services\Vector\QdrantService;
use Illuminate\Support\Str;
use Exception;

/**
 * Class IndexKnowledgeCommand
 *
 * This command handles the full indexing pipeline:
 * 1. Loads and chunks all markdown documents inside knowledge/ folder.
 * 2. Generates semantic vector embeddings for all text chunks via Gemini API.
 * 3. Deletes and recreates the Qdrant collection for a clean slate.
 * 4. Indexes (upserts) all chunks into Qdrant as points.
 *
 * Usage: php artisan knowledge:index
 *
 * @package App\Console\Commands
 */
class IndexKnowledgeCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'knowledge:index {--collection=portfolio : The Qdrant collection name to index into}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Index all markdown files from the knowledge base into the Qdrant vector database';

    /**
     * Execute the console command.
     *
     * @param MarkdownLoader $loader
     * @param EmbeddingService $embeddingService
     * @param QdrantService $qdrantService
     * @return int
     */
    public function handle(
        MarkdownLoader $loader,
        EmbeddingService $embeddingService,
        QdrantService $qdrantService
    ): int {
        $collectionName = $this->option('collection');

        $this->info("Starting knowledge base indexing...");

        // Step 1: Load and chunk markdown files
        $this->info("1. Loading and chunking markdown files from knowledge base...");
        try {
            $chunks = $loader->loadAll();
            $totalChunks = count($chunks);

            if ($totalChunks === 0) {
                $this->warn("No markdown chunks found in knowledge directory. Make sure files exist and are not empty.");
                return Command::FAILURE;
            }

            $this->info("Found {$totalChunks} text chunks across all markdown files.");
        } catch (Exception $e) {
            $this->error("Failed to load markdown files: " . $e->getMessage());
            return Command::FAILURE;
        }

        // Step 2: Generate vector embeddings via Gemini API
        $this->info("2. Generating vector embeddings using Google gemini-embedding-001...");
        $embeddings = [];
        $bar = $this->output->createProgressBar($totalChunks);
        $bar->start();

        try {
            // Group chunks into batches of 100 to avoid Gemini API batch payload limits
            $batches = array_chunk($chunks, 100);
            
            foreach ($batches as $batch) {
                $texts = array_column($batch, 'content');
                $batchEmbeddings = $embeddingService->generateBatch($texts);
                $embeddings = array_merge($embeddings, $batchEmbeddings);
                
                $bar->advance(count($batch));
            }
            $bar->finish();
            $this->newLine();
            $this->info("Successfully generated embeddings for all {$totalChunks} chunks.");
        } catch (Exception $e) {
            $this->newLine();
            $this->error("Failed to generate embeddings: " . $e->getMessage());
            return Command::FAILURE;
        }

        // Step 3: Recreate Qdrant collection for a clean slate
        $this->info("3. Recreating Qdrant collection '{$collectionName}'...");
        try {
            // Delete collection if it exists to wipe old/stale data
            $qdrantService->deleteCollection($collectionName);
            // Create collection (standard size for gemini-embedding-001 is 768 dimensions)
            $qdrantService->createCollection($collectionName, 768);
            $this->info("Collection '{$collectionName}' has been successfully recreated.");
        } catch (Exception $e) {
            $this->error("Failed to setup Qdrant collection: " . $e->getMessage());
            return Command::FAILURE;
        }

        // Step 4: Index points inside Qdrant
        $this->info("4. Indexing points inside Qdrant...");
        try {
            $points = [];
            foreach ($chunks as $index => $chunk) {
                $points[] = [
                    'id' => Str::uuid()->toString(),
                    'vector' => $embeddings[$index],
                    'payload' => [
                        'content' => $chunk['content'],
                        'source' => $chunk['source']
                    ]
                ];
            }

            // Group upsert points into chunks of 100 to avoid large payload requests
            $pointBatches = array_chunk($points, 100);
            foreach ($pointBatches as $batchIndex => $pointBatch) {
                $qdrantService->upsertPoints($collectionName, $pointBatch);
            }

            $this->info("Successfully uploaded all chunks to Qdrant!");
            $this->info("Knowledge base is now fully indexed and ready to use!");
            return Command::SUCCESS;
        } catch (Exception $e) {
            $this->error("Failed to upload points to Qdrant: " . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
