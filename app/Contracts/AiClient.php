<?php

namespace App\Contracts;

use App\Exceptions\AiException;

interface AiClient
{
    /**
     * Generate a structured JSON response conforming to the provided JSON schema.
     *
     * @param  array<string, mixed>  $responseSchema
     * @param  array<int, array{mime_type: string, data: string}>  $attachments  Base64-encoded inline attachments
     * @return array<string, mixed>
     *
     * @throws AiException
     */
    public function generateJson(
        string $systemPrompt,
        string $userPrompt,
        array $responseSchema,
        array $attachments = [],
    ): array;
}
