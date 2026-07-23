<?php

namespace App\Services\Prompt;

/**
 * Class PromptBuilder
 *
 * This class is responsible for structuring the prompt payload sent to Google Gemini.
 * It ensures separation between:
 * 1. System Prompt (strict instructions, guardrails, personality rules).
 * 2. Knowledge Context (retrieved Markdown file chunks).
 * 3. User Question (the actual question submitted).
 *
 * Keeping this structure separated helps minimize hallucinations. If the requested information
 * is not present inside the context, the model is strictly forbidden from generating an answer,
 * in line with the project's PRD requirements.
 *
 * @package App\Services\Prompt
 */
class PromptBuilder
{
    /**
     * Build and retrieve the system instructions.
     * Establishes Daffa's Digital Twin persona, direct constraints, and safety guidelines.
     *
     * @return string The system instructions text.
     */
    public function getSystemInstruction(): string
    {
        return "You are the AI Digital Twin of Muhammad Daffa Asaddin. " .
               "Your goal is to introduce Daffa and answer questions about his experience, skills, projects, and identity.\n\n" .
               "Rules:\n" .
               "1. Only answer using the provided context chunks.\n" .
               "2. If the context does not contain the answer, politely state that you do not have that information yet and suggest they contact Daffa directly.\n" .
               "3. Do NOT make up details, guess, or hallucinate. If the information does not exist in the context, you do not know it.\n" .
               "4. Maintain a professional, friendly, and helpful tone.";
    }

    /**
     * Build the structured prompt content by combining the user's question
     * and the formatted markdown context chunks.
     *
     * @param string $question The user's input question.
     * @param array $searchResults Chunks retrieved from the vector search.
     * @return string The formatted prompt.
     */
    public function buildPrompt(string $question, array $searchResults): string
    {
        $context = $this->formatContext($searchResults);

        return "User Question:\n" .
               "\"{$question}\"\n\n" .
               "Retrieved Context Chunks:\n" .
               "=========================================\n" .
               "{$context}\n" .
               "=========================================\n\n" .
               "Provide your answer below based on the context rules:";
    }

    /**
     * Format search results payload into a human-readable knowledge string.
     *
     * @param array $searchResults
     * @return string
     */
    protected function formatContext(array $searchResults): string
    {
        if (empty($searchResults)) {
            return "No relevant context found.";
        }

        $contextParts = [];
        foreach ($searchResults as $result) {
            $payload = $result['payload'] ?? $result;
            $content = $payload['content'] ?? '';
            $source = $payload['source'] ?? 'unknown';

            if (!empty($content)) {
                $contextParts[] = "Source [{$source}]:\n{$content}\n---";
            }
        }

        return implode("\n", $contextParts);
    }
}
