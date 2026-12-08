<?php

namespace Tests\Feature;

use App\Contracts\AiClient;
use App\Contracts\SearchProvider;
use App\DTOs\SearchResult;
use App\Jobs\ExtractFactsJob;
use App\Jobs\IngestSourceJob;
use App\Jobs\RunWebSearchJob;
use App\Models\Business;
use App\Models\Question;
use App\Models\Source;
use App\Services\Ingestion\FileParser;
use App\Services\Ingestion\LinkFetcher;
use App\Services\Ingestion\SsrfGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class IngestionPipelineTest extends TestCase
{
    use RefreshDatabase;

    public function test_ssrf_guard_blocks_private_ips_and_non_http_schemes(): void
    {
        $guard = new SsrfGuard();

        foreach (['http://127.0.0.1/admin', 'http://169.254.169.254/latest', 'http://192.168.1.1', 'file:///etc/passwd', 'http://localhost:8000'] as $badUrl) {
            try {
                $guard->assertSafeUrl($badUrl);
                $this->fail("Expected SSRF guard to block {$badUrl}");
            } catch (RuntimeException $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
    }

    public function test_blocked_social_link_creates_blocked_source_question_without_crashing(): void
    {
        $guard = Mockery::mock(SsrfGuard::class);
        $guard->shouldReceive('assertSafeUrl')->once()->with('https://instagram.com/sunrisebakery');
        $this->app->instance(SsrfGuard::class, $guard);

        Http::fake([
            'https://instagram.com/*' => Http::response('<html><body>Log in to Instagram to continue</body></html>', 200),
        ]);

        $business = Business::factory()->create(['status' => Business::STATUS_INGESTING]);
        $source = Source::factory()->create([
            'business_id' => $business->id,
            'type' => Source::TYPE_SOCIAL_LINK,
            'url' => 'https://instagram.com/sunrisebakery',
            'fetch_status' => Source::STATUS_PENDING,
        ]);

        (new IngestSourceJob($source->id))->handle(
            app(LinkFetcher::class),
            app(FileParser::class),
        );

        $source->refresh();
        $this->assertEquals(Source::STATUS_BLOCKED, $source->fetch_status);
        $this->assertDatabaseHas('questions', [
            'business_id' => $business->id,
            'type' => Question::TYPE_BLOCKED_SOURCE,
            'status' => Question::STATUS_OPEN,
        ]);
    }

    public function test_scanned_pdf_falls_back_to_ai_multimodal_and_images_extract_visible_text(): void
    {
        Queue::fake([ExtractFactsJob::class]);
        Storage::fake('public');
        Storage::disk('public')->put('businesses/1/uploads/scanned.pdf', '%PDF-1.4 fake scanned bytes');
        Storage::disk('public')->put('businesses/1/uploads/sign.png', 'fake png bytes');

        $ai = Mockery::mock(AiClient::class);
        $ai->shouldReceive('generateJson')
            ->once()
            ->andReturn(['extracted_text' => 'Menu: Espresso $4.00']);
        $ai->shouldReceive('generateJson')
            ->once()
            ->andReturn(['alt_text' => 'Coffee shop storefront sign', 'visible_text' => 'Open 7am - 5pm']);
        $this->app->instance(AiClient::class, $ai);

        $business = Business::factory()->create(['status' => Business::STATUS_INGESTING]);
        $pdfSource = Source::factory()->create([
            'business_id' => $business->id,
            'type' => Source::TYPE_FILE,
            'path' => 'businesses/1/uploads/scanned.pdf',
            'meta' => ['extension' => 'pdf'],
            'fetch_status' => Source::STATUS_PENDING,
        ]);
        $imgSource = Source::factory()->create([
            'business_id' => $business->id,
            'type' => Source::TYPE_FILE,
            'path' => 'businesses/1/uploads/sign.png',
            'meta' => ['extension' => 'png'],
            'fetch_status' => Source::STATUS_PENDING,
        ]);

        (new IngestSourceJob($pdfSource->id))->handle(app(LinkFetcher::class), app(FileParser::class));
        (new IngestSourceJob($imgSource->id))->handle(app(LinkFetcher::class), app(FileParser::class));

        $this->assertEquals('Menu: Espresso $4.00', $pdfSource->fresh()->raw_text);
        $this->assertEquals('Open 7am - 5pm', $imgSource->fresh()->raw_text);
        $this->assertEquals('Coffee shop storefront sign', $imgSource->fresh()->meta['alt_text']);
    }

    public function test_web_search_with_multiple_candidates_creates_disambiguation_question(): void
    {
        $search = Mockery::mock(SearchProvider::class);
        $search->shouldReceive('searchBusiness')->once()->with('Sunrise Bakery', 'Austin')->andReturn(
            new SearchResult([
                ['name' => 'Sunrise Bakery Downtown', 'address' => '100 Congress Ave', 'url' => 'https://a.example.com', 'snippet' => 'Downtown Austin'],
                ['name' => 'Sunrise Bakery North', 'address' => '900 Lamar Blvd', 'url' => 'https://b.example.com', 'snippet' => 'North Austin'],
            ], 'Multiple matches found.')
        );

        $business = Business::factory()->create([
            'name' => 'Sunrise Bakery',
            'city' => 'Austin',
            'status' => Business::STATUS_INGESTING,
        ]);

        (new RunWebSearchJob($business->id))->handle($search);

        $this->assertEquals(Business::STATUS_DISAMBIGUATION, $business->fresh()->status);
        $this->assertDatabaseHas('questions', [
            'business_id' => $business->id,
            'type' => Question::TYPE_DISAMBIGUATION,
            'status' => Question::STATUS_OPEN,
        ]);
    }

    public function test_web_search_failure_degrades_gracefully_with_prompt_to_paste_links(): void
    {
        $search = Mockery::mock(SearchProvider::class);
        $search->shouldReceive('searchBusiness')->once()->andReturn(
            new SearchResult([], '', [
                'error' => true,
                'status' => 429,
                'reason' => 'Web search grounding unavailable (HTTP 429). Please paste your website or social links manually.',
            ])
        );

        $business = Business::factory()->create(['status' => Business::STATUS_INGESTING]);
        (new RunWebSearchJob($business->id))->handle($search);

        $webSource = $business->sources()->where('type', Source::TYPE_WEB_SEARCH)->firstOrFail();
        $this->assertEquals(Source::STATUS_PARTIAL, $webSource->fetch_status);
        $this->assertStringContainsString('paste your website or social links', $webSource->meta['reason'] ?? '');
    }
}
