<?php

namespace App\Services\Ai;

use App\Contracts\AiClient;
use App\Exceptions\AiException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class GeminiClient implements AiClient
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model,
        private readonly string $baseUrl,
        private readonly int $timeout = 60,
    ) {}

    public function generateJson(
        string $systemPrompt,
        string $userPrompt,
        array $responseSchema,
        array $attachments = [],
    ): array {
        if ($this->apiKey === '') {
            throw AiException::missingApiKey();
        }

        $parts = [['text' => $userPrompt]];
        foreach ($attachments as $attachment) {
            $parts[] = [
                'inlineData' => [
                    'mimeType' => $attachment['mime_type'],
                    'data' => $attachment['data'],
                ],
            ];
        }

        $rawText = $this->callGemini($systemPrompt, $parts, $responseSchema);
        $decoded = $this->decodeJson($rawText);

        if ($decoded !== null) {
            return $decoded;
        }

        // Retry once with a repair prompt if Gemini returned malformed JSON.
        $repairPrompt = "Your previous response was not valid JSON. Return ONLY valid JSON matching the schema, with no markdown fences or extra text.\n\nMalformed output:\n{$rawText}";
        $repairedText = $this->callGemini($systemPrompt, [['text' => $repairPrompt]], $responseSchema);
        $repaired = $this->decodeJson($repairedText);

        if ($repaired === null) {
            throw AiException::invalidJson(json_last_error_msg());
        }

        return $repaired;
    }

    /**
     * @param  array<int, array<string, mixed>>  $parts
     * @param  array<string, mixed>  $responseSchema
     */
    private function callGemini(string $systemPrompt, array $parts, array $responseSchema): string
    {
        $endpoint = "{$this->baseUrl}/models/{$this->model}:generateContent?key={$this->apiKey}";

        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => $systemPrompt]],
            ],
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => $parts,
                ],
            ],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'responseSchema' => $responseSchema,
                'temperature' => 0.2,
            ],
        ];

        $response = Http::timeout($this->timeout)
            ->acceptJson()
            ->post($endpoint, $payload);

        if (in_array($response->status(), [502, 503, 504], true)) {
            usleep(800_000);
            $response = Http::timeout($this->timeout)
                ->acceptJson()
                ->post($endpoint, $payload);
        }

        $this->throwIfFailed($response);

        return (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
    }

    private function throwIfFailed(Response $response): void
    {
        if ($response->successful()) {
            return;
        }

        if ($response->status() === 429) {
            throw AiException::rateLimited();
        }

        $message = (string) data_get($response->json(), 'error.message', $response->body());
        throw AiException::requestFailed($response->status(), $message);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeJson(string $raw): ?array
    {
        $cleaned = trim($raw);
        if (str_starts_with($cleaned, '```')) {
            $cleaned = preg_replace('/^```(?:json)?\s*|\s*```$/', '', $cleaned) ?? $cleaned;
        }

        $decoded = json_decode($cleaned, true);

        return is_array($decoded) ? $decoded : null;
    }
}
