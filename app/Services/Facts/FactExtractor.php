<?php

namespace App\Services\Facts;

use App\Contracts\AiClient;
use App\Models\Fact;
use App\Models\Source;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class FactExtractor
{
    public function __construct(
        private readonly AiClient $aiClient,
    ) {}

    /**
     * Extract candidate facts with supporting snippets from a single source's raw text.
     *
     * @return array<int, Fact>
     */
    public function extractFromSource(Source $source): array
    {
        $rawText = trim((string) $source->raw_text);
        if ($rawText === '') {
            return [];
        }

        $truncated = mb_substr($rawText, 0, 6000);
        $systemPrompt = $this->systemPrompt();

        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'facts' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'key' => ['type' => 'STRING'],
                            'value' => ['type' => 'STRING'],
                            'snippet' => ['type' => 'STRING'],
                            'confidence' => ['type' => 'NUMBER'],
                        ],
                        'required' => ['key', 'value', 'snippet', 'confidence'],
                    ],
                ],
            ],
            'required' => ['facts'],
        ];

        $response = $this->aiClient->generateJson(
            systemPrompt: $systemPrompt,
            userPrompt: "Source ({$source->type}):\n{$truncated}",
            responseSchema: $schema,
        );

        return $this->storeExtractedFacts($source->business_id, $source->id, $response['facts'] ?? []);
    }

    /**
     * Extract facts from multiple sources in a SINGLE Gemini call to drastically reduce tokens and RPM.
     *
     * @param  Collection<int, Source>  $sources
     * @return array<int, Fact>
     */
    public function extractFromBatch(Collection $sources): array
    {
        $nonEmpty = $sources->filter(fn (Source $s) => trim((string) $s->raw_text) !== '')->values();
        if ($nonEmpty->isEmpty()) {
            return [];
        }

        if ($nonEmpty->count() === 1) {
            return $this->extractFromSource($nonEmpty->first());
        }

        $businessId = $nonEmpty->first()->business_id;
        $blocks = $nonEmpty->map(function (Source $s): string {
            $text = mb_substr(trim((string) $s->raw_text), 0, 3500);

            return "[SOURCE #{$s->id} | {$s->type}]\n{$text}";
        })->implode("\n\n---\n\n");

        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'facts' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'source_id' => ['type' => 'INTEGER'],
                            'key' => ['type' => 'STRING'],
                            'value' => ['type' => 'STRING'],
                            'snippet' => ['type' => 'STRING'],
                            'confidence' => ['type' => 'NUMBER'],
                        ],
                        'required' => ['source_id', 'key', 'value', 'snippet', 'confidence'],
                    ],
                ],
            ],
            'required' => ['facts'],
        ];

        $response = $this->aiClient->generateJson(
            systemPrompt: $this->systemPrompt().' Include the exact integer source_id from [SOURCE #id] for each fact.',
            userPrompt: $blocks,
            responseSchema: $schema,
        );

        $validSourceIds = $nonEmpty->pluck('id')->all();
        $created = [];
        foreach ($response['facts'] ?? [] as $item) {
            if (! is_array($item)) {
                continue;
            }
            $sid = (int) ($item['source_id'] ?? 0);
            if (! in_array($sid, $validSourceIds, true)) {
                $sid = $nonEmpty->first()->id;
            }
            $created = array_merge($created, $this->storeExtractedFacts($businessId, $sid, [$item]));
        }

        return $created;
    }

    private function systemPrompt(): string
    {
        return 'Extract ONLY factual claims explicitly stated in the text. NEVER invent phone, address, hours, prices, years, awards, or reviews. Every fact MUST have an exact short quote in "snippet". Allowed keys: name, city, phone, email, address, hours, services, prices, about, years_in_business, awards, testimonials, website, social_instagram, social_facebook, social_youtube, social_linkedin, social_x.';
    }

    /**
     * @param  array<int, mixed>  $items
     * @return array<int, Fact>
     */
    private function storeExtractedFacts(int $businessId, int $sourceId, array $items): array
    {
        $created = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $key = Str::snake(trim((string) ($item['key'] ?? '')));
            $value = trim((string) ($item['value'] ?? ''));
            $snippet = trim((string) ($item['snippet'] ?? ''));
            $confidence = (float) ($item['confidence'] ?? 0.8);

            if ($key === '' || $value === '' || $snippet === '') {
                continue;
            }

            $normalizedValue = ['value' => $value];
            $confidence = max(0.0, min(1.0, $confidence));

            $alreadyExists = Fact::where('business_id', $businessId)
                ->where('key', $key)
                ->get()
                ->contains(fn (Fact $existing) =>
                    $existing->source_id === $sourceId
                    && mb_strtolower(trim((string) ($existing->value['value'] ?? ''))) === mb_strtolower($value)
                );

            if ($alreadyExists) {
                continue;
            }

            $created[] = Fact::create([
                'business_id' => $businessId,
                'source_id' => $sourceId,
                'key' => $key,
                'value' => $normalizedValue,
                'snippet' => mb_substr($snippet, 0, 500),
                'confidence' => $confidence,
                'status' => Fact::STATUS_PENDING,
            ]);
        }

        return $created;
    }
}
