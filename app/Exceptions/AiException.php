<?php

namespace App\Exceptions;

use RuntimeException;

class AiException extends RuntimeException
{
    public static function missingApiKey(): self
    {
        return new self('Gemini API key is not configured. Set GEMINI_API_KEY in your .env file.');
    }

    public static function rateLimited(): self
    {
        return new self('AI service rate limit reached. Please wait a moment and retry.');
    }

    public static function invalidJson(string $detail = ''): self
    {
        $suffix = $detail !== '' ? " ({$detail})" : '';

        return new self("AI returned invalid structured JSON even after a repair attempt{$suffix}.");
    }

    public static function requestFailed(int $status, string $message = ''): self
    {
        return new self("AI request failed (HTTP {$status}): {$message}");
    }
}
