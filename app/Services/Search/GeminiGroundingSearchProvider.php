<?php

namespace App\Services\Search;

use App\Contracts\SearchProvider;
use App\DTOs\SearchResult;
use Illuminate\Support\Facades\Http;

class GeminiGroundingSearchProvider implements SearchProvider
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model,
        private readonly string $baseUrl,
        private readonly int $timeout = 60,
    ) {}

    public function searchBusiness(string $name, string $city): SearchResult
    {
        if ($this->apiKey === '') {
            return new SearchResult([], '', ['skipped' => 'missing_api_key']);
        }

        $endpoint = "{$this->baseUrl}/models/{$this->model}:generateContent?key={$this->apiKey}";

        $prompt = <<<PROMPT
Search for the business "{$name}" in "{$city}".
Return a JSON object with:
- "candidates": an array of matching real businesses found in search results, each with keys "name" (string), "address" (string or null), "url" (string or null), "snippet" (string or null).
- "summary": a concise plain-text summary of the verified public facts found (phone, address, hours, services, website) or empty string if none found.
Do NOT invent any business or facts. If nothing is found, return {"candidates": [], "summary": ""}.
Return ONLY valid JSON.
PROMPT;

        $response = Http::timeout($this->timeout)
            ->acceptJson()
            ->post($endpoint, [
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [['text' => $prompt]],
                    ],
                ],
                'tools' => [
                    ['google_search' => new \stdClass()],
                ],
                'generationConfig' => [
                    'temperature' => 0.1,
                ],
            ]);

        if (! $response->successful()) {
            return new SearchResult([], '', [
                'error' => true,
                'status' => $response->status(),
                'reason' => 'Web search grounding unavailable (HTTP '.$response->status().'). Please paste your website or social links manually.',
            ]);
        }

        $text = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
        $cleaned = trim(preg_replace('/^```(?:json)?\s*|\s*```$/', '', trim($text)) ?? $text);
        $decoded = json_decode($cleaned, true);

        $candidates = is_array($decoded['candidates'] ?? null) ? $decoded['candidates'] : [];
        $summary = is_string($decoded['summary'] ?? null) ? $decoded['summary'] : $text;

        return new SearchResult(
            candidates: array_values(array_filter($candidates, fn ($c) => is_array($c) && ! empty($c['name']))),
            rawText: $summary,
            meta: [
                'grounding_chunks' => data_get($response->json(), 'candidates.0.groundingMetadata.groundingChunks', []),
            ],
        );
    }
}
