<?php

namespace Tests\Feature;

use App\Exceptions\AiException;
use App\Services\Ai\GeminiClient;
use App\Services\Search\GeminiGroundingSearchProvider;
use App\Services\Search\NullSearchProvider;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiClientAndSearchTest extends TestCase
{
    public function test_gemini_client_returns_structured_json(): void
    {
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [['text' => '{"facts":[{"key":"phone","value":"555-0100"}]}']],
                    ],
                ]],
            ], 200),
        ]);

        $client = new GeminiClient('test-key', 'gemini-2.5-flash', 'https://generativelanguage.googleapis.com/v1beta');
        $result = $client->generateJson('Extract facts', 'Call 555-0100', ['type' => 'OBJECT']);

        $this->assertEquals('555-0100', $result['facts'][0]['value']);
    }

    public function test_gemini_client_retries_once_on_invalid_json(): void
    {
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::sequence()
                ->push(['candidates' => [['content' => ['parts' => [['text' => 'not valid json']]]]]])
                ->push(['candidates' => [['content' => ['parts' => [['text' => '{"ok":true}']]]]]]),
        ]);

        $client = new GeminiClient('test-key', 'gemini-2.5-flash', 'https://generativelanguage.googleapis.com/v1beta');
        $result = $client->generateJson('System', 'User', ['type' => 'OBJECT']);

        $this->assertTrue($result['ok']);
        Http::assertSentCount(2);
    }

    public function test_gemini_client_throws_after_failed_repair_attempt(): void
    {
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => 'still broken']]]]],
            ], 200),
        ]);

        $this->expectException(AiException::class);

        $client = new GeminiClient('test-key', 'gemini-2.5-flash', 'https://generativelanguage.googleapis.com/v1beta');
        $client->generateJson('System', 'User', ['type' => 'OBJECT']);
    }

    public function test_gemini_client_throws_readable_error_on_rate_limit(): void
    {
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'Quota exceeded']], 429),
        ]);

        $this->expectException(AiException::class);
        $this->expectExceptionMessage('rate limit');

        $client = new GeminiClient('test-key', 'gemini-2.5-flash', 'https://generativelanguage.googleapis.com/v1beta');
        $client->generateJson('System', 'User', ['type' => 'OBJECT']);
    }

    public function test_gemini_grounding_search_provider_parses_candidates(): void
    {
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'candidates' => [
                                    ['name' => 'Acme Dental', 'address' => '100 Main St', 'url' => 'https://acmedental.example.com', 'snippet' => 'Dentist in Austin'],
                                ],
                                'summary' => 'Acme Dental at 100 Main St.',
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $provider = new GeminiGroundingSearchProvider('test-key', 'gemini-2.5-flash', 'https://generativelanguage.googleapis.com/v1beta');
        $result = $provider->searchBusiness('Acme Dental', 'Austin');

        $this->assertCount(1, $result->candidates);
        $this->assertEquals('Acme Dental', $result->candidates[0]['name']);
        $this->assertStringContainsString('100 Main St', $result->rawText);
    }

    public function test_null_search_provider_returns_empty_result(): void
    {
        $provider = new NullSearchProvider();
        $result = $provider->searchBusiness('Acme Dental', 'Austin');

        $this->assertSame([], $result->candidates);
        $this->assertSame('', $result->rawText);
    }
}
