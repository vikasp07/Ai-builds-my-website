<?php

namespace Tests\Feature;

use App\Contracts\AiClient;
use App\Exceptions\AiException;
use App\Jobs\ExtractFactsJob;
use App\Models\Business;
use App\Models\Fact;
use App\Models\Source;
use App\Services\Facts\FactExtractor;
use App\Services\Facts\FactReconciler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class FactExtractionTest extends TestCase
{
    use RefreshDatabase;

    public function test_fact_extractor_stores_facts_with_snippets_and_rejects_facts_without_snippets(): void
    {
        $ai = Mockery::mock(AiClient::class);
        $ai->shouldReceive('generateJson')->once()->andReturn([
            'facts' => [
                [
                    'key' => 'phone',
                    'value' => '(512) 555-0142',
                    'snippet' => 'Call us at (512) 555-0142',
                    'confidence' => 0.98,
                ],
                [
                    'key' => 'years_in_business',
                    'value' => '25 years',
                    'snippet' => '', // No supporting snippet -> must be rejected
                    'confidence' => 0.50,
                ],
            ],
        ]);
        $this->app->instance(AiClient::class, $ai);

        $business = Business::factory()->create();
        $source = Source::factory()->create([
            'business_id' => $business->id,
            'raw_text' => 'Call us at (512) 555-0142 for custom cakes.',
        ]);

        $facts = app(FactExtractor::class)->extractFromSource($source);

        $this->assertCount(1, $facts);
        $this->assertDatabaseHas('facts', [
            'business_id' => $business->id,
            'source_id' => $source->id,
            'key' => 'phone',
            'status' => Fact::STATUS_PENDING,
        ]);
        $this->assertDatabaseMissing('facts', [
            'business_id' => $business->id,
            'key' => 'years_in_business',
        ]);
    }

    public function test_re_running_extraction_does_not_duplicate_identical_facts(): void
    {
        $ai = Mockery::mock(AiClient::class);
        $ai->shouldReceive('generateJson')->twice()->andReturn([
            'facts' => [
                [
                    'key' => 'phone',
                    'value' => '(512) 555-0142',
                    'snippet' => 'Call (512) 555-0142',
                    'confidence' => 0.95,
                ],
            ],
        ]);
        $this->app->instance(AiClient::class, $ai);

        $business = Business::factory()->create();
        $source = Source::factory()->create([
            'business_id' => $business->id,
            'raw_text' => 'Call (512) 555-0142',
        ]);

        $extractor = app(FactExtractor::class);
        $extractor->extractFromSource($source);
        $extractor->extractFromSource($source);

        $this->assertEquals(1, Fact::where('business_id', $business->id)->where('key', 'phone')->count());
    }

    public function test_extract_facts_job_records_readable_error_on_ai_failure(): void
    {
        $ai = Mockery::mock(AiClient::class);
        $ai->shouldReceive('generateJson')->once()->andThrow(AiException::rateLimited());
        $this->app->instance(AiClient::class, $ai);

        $business = Business::factory()->create();
        $source = Source::factory()->create([
            'business_id' => $business->id,
            'raw_text' => 'Some valid business text.',
        ]);

        (new ExtractFactsJob($source->id))->handle(app(FactExtractor::class), app(FactReconciler::class));

        $this->assertStringContainsString('rate limit', $source->fresh()->meta['extraction_error'] ?? '');
    }
}
