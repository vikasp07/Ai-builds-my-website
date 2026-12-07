<?php

namespace App\Services\Facts;

use App\Contracts\AiClient;
use App\Models\Fact;
use App\Models\Source;
use Illuminate\Support\Str;

class FactExtractor
{
    public function __construct(
        private readonly AiClient $aiClient,
    ) {}

    /**
     * Extract candidate facts with supporting snippets from a source's raw text.
     *
     * @return array<int, Fact>
     */
    public function extractFromSource(Source $source): array
    {
        $rawText = trim((string) $source->raw_text);
        if ($rawText === '') {
            return [];
        }

        $systemPrompt = <<<'PROMPT'
You are a strict fact-extraction engine for a business website builder.
Extract ONLY factual claims explicitly stated in the provided source text.
NEVER invent, guess, or extrapolate phone numbers, addresses, hours, prices, years in business, awards, or reviews.
For every extracted fact, you MUST provide an exact short supporting quote ("snippet") copied from the source text.
If no supporting quote exists, do NOT include the fact.
Allowed keys include: name, city, phone, email, address, hours, services, prices, about, years_in_business, awards, testimonials, website, social_instagram, social_facebook, social_linkedin, social_x.
PROMPT;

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
            userPrompt: "Source type: {$source->type}\n\nSource text:\n{$rawText}",
            responseSchema: $schema,
        );

        $created = [];
        $items = $response['facts'] ?? [];
        if (! is_array($items)) {
            return [];
        }

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $key = Str::snake(trim((string) ($item['key'] ?? '')));
            $value = trim((string) ($item['value'] ?? ''));
            $snippet = trim((string) ($item['snippet'] ?? ''));
            $confidence = (float) ($item['confidence'] ?? 0.8);

            // Reject any extraction output without a supporting snippet or value.
            if ($key === '' || $value === '' || $snippet === '') {
                continue;
            }

            $normalizedValue = ['value' => $value];
            $confidence = max(0.0, min(1.0, $confidence));

            $alreadyExists = Fact::where('business_id', $source->business_id)
                ->where('key', $key)
                ->get()
                ->contains(fn (Fact $existing) =>
                    $existing->source_id === $source->id
                    && mb_strtolower(trim((string) ($existing->value['value'] ?? ''))) === mb_strtolower($value)
                );

            if ($alreadyExists) {
                continue;
            }

            $created[] = Fact::create([
                'business_id' => $source->business_id,
                'source_id' => $source->id,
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
