<?php

namespace App\Services\Knowledge;

use Illuminate\Support\Facades\File;

/**
 * Class MarkdownLoader
 * 
 * This service is responsible for loading and preparing raw Markdown files 
 * from the knowledge base directory for use in a Retrieval-Augmented Generation (RAG) 
 * pipeline. It reads all files recursively, normalizes their paths, and breaks down 
 * the text content into small, overlapping chunks to fit within LLM context windows 
 * and improve retrieval relevance.
 *
 * @package App\Services\Knowledge
 */
class MarkdownLoader
{
    /**
     * The maximum number of characters that a single text chunk can contain.
     * Higher values preserve more surrounding context but consume more tokens.
     * 
     * @var int
     */
    protected int $chunkSize;

    /**
     * The number of characters that adjacent chunks will overlap.
     * Overlapping ensures that context (like sentences or sections) is not lost
     * at the boundary splits between chunks.
     * 
     * @var int
     */
    protected int $overlap;

    /**
     * MarkdownLoader Constructor.
     *
     * @param int $chunkSize The character limit for each individual text block (default: 1000).
     * @param int $overlap The character count to overlap between adjacent blocks (default: 100).
     */
    public function __construct(int $chunkSize = 1000, int $overlap = 100)
    {
        $this->chunkSize = $chunkSize;
        $this->overlap = $overlap;
    }

    /**
     * Recursively reads all Markdown (.md) files from the knowledge base directory,
     * splits their text contents into overlapping chunks, and returns an array of chunks
     * with their associated source files.
     *
     * @return array An array of associative arrays, each representing a chunk:
     *               [
     *                   [
     *                       'content' => 'Chunked text snippet content...',
     *                       'source'  => 'relative/path/to/file.md'
     *                   ],
     *                   ...
     *               ]
     */
    public function loadAll(): array
    {
        $directory = base_path('knowledge');
        $chunks = [];

        // Verify the knowledge directory exists. If not, return an empty array 
        // to avoid directory-not-found exceptions.
        if (!File::exists($directory)) {
            return $chunks;
        }

        // Recursively fetch all files inside the knowledge directory.
        // This includes nested subdirectories like knowledge/about/ and knowledge/projects/.
        $files = File::allFiles($directory);

        foreach ($files as $file) {
            // Only process Markdown files (.md extension).
            if ($file->getExtension() === 'md') {
                $content = $file->getContents();

                // Normalize file paths to use forward slashes (/) even on Windows systems,
                // ensuring consistent source identification in vector databases or APIs.
                $relativePath = str_replace('\\', '/', $file->getRelativePathname());

                // Segment the raw text into smaller overlapping chunks.
                $fileChunks = $this->chunkText($content);

                // Map each chunk to the output structure alongside its source file.
                foreach ($fileChunks as $chunkContent) {
                    $chunks[] = [
                        'content' => $chunkContent,
                        'source' => $relativePath,
                    ];
                }
            }
        }

        return $chunks;
    }

    /**
     * Splits a raw string into an array of smaller string slices based on
     * the configured chunk size and overlap size.
     *
     * This implementation uses multibyte string functions (mb_substr, mb_strlen)
     * to safely handle UTF-8 encoded characters, preventing character corruption.
     *
     * @param string $text The full raw text content of the markdown file.
     * @return array An array of string chunks.
     */
    protected function chunkText(string $text): array
    {
        $textLength = mb_strlen($text);
        $chunks = [];

        // If the entire text is shorter than the target chunk size, 
        // return it as a single chunk immediately.
        if ($textLength <= $this->chunkSize) {
            return [$text];
        }

        // Calculate the step size (how many characters to advance before starting the next chunk).
        $step = $this->chunkSize - $this->overlap;
        $start = 0;

        // Loop through the text and extract substrings.
        // The step size determines the start point of each consecutive chunk.
        while ($start < $textLength) {
            $chunks[] = mb_substr($text, $start, $this->chunkSize);
            $start += $step;

            // Infinite loop safety guard:
            // If step is 0 or negative (due to misconfiguration where overlap >= chunkSize),
            // break the loop immediately to prevent CPU exhaustion.
            if ($step <= 0) {
                break;
            }
        }

        return $chunks;
    }
}
