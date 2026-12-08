<?php

namespace Tests\Feature;

use App\Contracts\AiClient;
use App\Contracts\SearchProvider;
use App\DTOs\SearchResult;
use App\Exceptions\AiException;
use App\Jobs\IngestSourceJob;
use App\Models\Business;
use App\Models\Fact;
use App\Models\Source;
use App\Models\User;
use App\Services\Ingestion\FileParser;
use App\Services\Ingestion\LinkFetcher;
use App\Services\Ingestion\SsrfGuard;
use App\Services\SourceRegistrar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class IngestionPendingFixTest extends TestCase
{
    use RefreshDatabase;

    public function test_source_classification_handles_youtube_instagram_google_and_web_links(): void
    {
        $registrar = new SourceRegistrar();

        $this->assertEquals(Source::TYPE_SOCIAL_LINK, $registrar->classifyUrl('https://www.youtube.com/@aniketgaikwadofficial8336'));
        $this->assertEquals(Source::TYPE_SOCIAL_LINK, $registrar->classifyUrl('https://youtu.be/abc123'));
        $this->assertEquals(Source::TYPE_SOCIAL_LINK, $registrar->classifyUrl('https://www.instagram.com/feel_the_beatofficial/'));
        $this->assertEquals(Source::TYPE_SOCIAL_LINK, $registrar->classifyUrl('https://x.com/mybiz'));
        $this->assertEquals(Source::TYPE_GOOGLE_LISTING, $registrar->classifyUrl('https://maps.app.goo.gl/xyz'));
        $this->assertEquals(Source::TYPE_WEB_LINK, $registrar->classifyUrl('https://feelthebeat.example.com'));
    }

    public function test_stale_pending_sources_show_queue_warning_banner_and_process_now_runs_sync(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create([
            'user_id' => $user->id,
            'status' => Business::STATUS_INGESTING,
        ]);

        $source = Source::factory()->create([
            'business_id' => $business->id,
            'type' => Source::TYPE_WEB_LINK,
            'url' => 'https://example.com',
            'fetch_status' => Source::STATUS_PENDING,
            'created_at' => now()->subMinutes(2),
            'updated_at' => now()->subMinutes(2),
        ]);

        $this->actingAs($user)
            ->get(route('businesses.show', $business))
            ->assertOk()
            ->assertSee('Queue worker may not be running.')
            ->assertSee('Process now');

        $this->actingAs($user)
            ->getJson(route('businesses.status', $business))
            ->assertOk()
            ->assertJson(['pending_sources' => 1, 'stale_pending' => true]);

        $guard = Mockery::mock(SsrfGuard::class);
        $guard->shouldReceive('assertSafeUrl')->once();
        $this->app->instance(SsrfGuard::class, $guard);

        Http::fake([
            'https://example.com' => Http::response('<html><title>Feel The Beat</title><body>Dance classes in Pune. Call 555-0199.</body></html>', 200),
        ]);

        $ai = Mockery::mock(AiClient::class);
        $ai->shouldReceive('generateJson')->once()->andReturn([
            'facts' => [[
                'key' => 'services',
                'value' => 'Dance classes',
                'snippet' => 'Dance classes in Pune.',
                'confidence' => 0.95,
            ]],
        ]);
        $this->app->instance(AiClient::class, $ai);

        $search = Mockery::mock(SearchProvider::class);
        $search->shouldReceive('searchBusiness')->once()->andReturn(new SearchResult([], ''));
        $this->app->instance(SearchProvider::class, $search);

        $this->actingAs($user)
            ->post(route('businesses.process', $business))
            ->assertRedirect(route('businesses.show', $business));

        $this->assertEquals(Source::STATUS_OK, $source->fresh()->fetch_status);
        $this->assertDatabaseHas('facts', [
            'business_id' => $business->id,
            'key' => 'services',
        ]);
    }

    public function test_image_ingestion_marks_ok_with_alt_text_and_never_turns_description_into_fact(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('businesses/1/uploads/studio.jpg', 'fake-jpg');

        $ai = Mockery::mock(AiClient::class);
        $ai->shouldReceive('generateJson')
            ->once()
            ->andReturn([
                'alt_text' => 'Dancers practicing inside a bright studio',
                'visible_text' => '',
            ]);
        $this->app->instance(AiClient::class, $ai);

        $business = Business::factory()->create(['status' => Business::STATUS_INGESTING]);
        $source = Source::factory()->create([
            'business_id' => $business->id,
            'type' => Source::TYPE_FILE,
            'path' => 'businesses/1/uploads/studio.jpg',
            'meta' => ['extension' => 'jpg'],
            'fetch_status' => Source::STATUS_PENDING,
        ]);

        (new IngestSourceJob($source->id))->handle(app(LinkFetcher::class), app(FileParser::class));

        $source->refresh();
        $this->assertEquals(Source::STATUS_OK, $source->fetch_status);
        $this->assertEquals('Dancers practicing inside a bright studio', $source->meta['alt_text']);
        $this->assertNull($source->raw_text);
        $this->assertDatabaseCount('facts', 0);
    }

    public function test_image_ingestion_failure_marks_failed_with_reason(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('businesses/1/uploads/broken.jpg', 'fake-jpg');

        $ai = Mockery::mock(AiClient::class);
        $ai->shouldReceive('generateJson')->once()->andThrow(AiException::missingApiKey());
        $this->app->instance(AiClient::class, $ai);

        $business = Business::factory()->create(['status' => Business::STATUS_INGESTING]);
        $source = Source::factory()->create([
            'business_id' => $business->id,
            'type' => Source::TYPE_FILE,
            'path' => 'businesses/1/uploads/broken.jpg',
            'meta' => ['extension' => 'jpg'],
            'fetch_status' => Source::STATUS_PENDING,
        ]);

        (new IngestSourceJob($source->id))->handle(app(LinkFetcher::class), app(FileParser::class));

        $source->refresh();
        $this->assertEquals(Source::STATUS_FAILED, $source->fetch_status);
        $this->assertStringContainsString('Image analysis failed', $source->meta['error'] ?? '');
    }

    public function test_generation_is_refused_with_zero_confirmed_facts_or_pending_sources(): void
    {
        $ai = Mockery::mock(AiClient::class);
        $ai->shouldNotReceive('generateJson');
        $this->app->instance(AiClient::class, $ai);

        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id]);

        // 1. Zero confirmed facts -> refused
        $this->actingAs($user)
            ->post(route('businesses.generate', $business))
            ->assertRedirect(route('businesses.facts', $business))
            ->assertSessionHas('error');
        $this->assertDatabaseCount('sites', 0);

        // 2. Minimum facts present, but a source is still pending -> refused
        Fact::factory()->create(['business_id' => $business->id, 'key' => 'name', 'value' => ['value' => 'Test'], 'status' => Fact::STATUS_CONFIRMED]);
        Fact::factory()->create(['business_id' => $business->id, 'key' => 'services', 'value' => ['value' => 'Dance'], 'status' => Fact::STATUS_CONFIRMED]);
        Fact::factory()->create(['business_id' => $business->id, 'key' => 'phone', 'value' => ['value' => '555-0100'], 'status' => Fact::STATUS_CONFIRMED]);
        Source::factory()->create(['business_id' => $business->id, 'fetch_status' => Source::STATUS_PENDING]);

        $this->actingAs($user)
            ->post(route('businesses.generate', $business))
            ->assertRedirect(route('businesses.facts', $business))
            ->assertSessionHas('error');
        $this->assertDatabaseCount('sites', 0);
    }

    public function test_generation_with_blocked_source_requires_explicit_confirmation(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id]);
        Fact::factory()->create(['business_id' => $business->id, 'key' => 'name', 'value' => ['value' => 'Test'], 'status' => Fact::STATUS_CONFIRMED]);
        Fact::factory()->create(['business_id' => $business->id, 'key' => 'services', 'value' => ['value' => 'Dance'], 'status' => Fact::STATUS_CONFIRMED]);
        Fact::factory()->create(['business_id' => $business->id, 'key' => 'phone', 'value' => ['value' => '555-0100'], 'status' => Fact::STATUS_CONFIRMED]);
        Source::factory()->create(['business_id' => $business->id, 'fetch_status' => Source::STATUS_BLOCKED]);

        $this->actingAs($user)
            ->post(route('businesses.generate', $business))
            ->assertRedirect(route('businesses.facts', $business))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('sites', 0);
    }

    public function test_batched_image_ingestion_and_batched_fact_extraction_use_single_ai_call_each(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('businesses/1/uploads/img1.jpg', 'jpg1');
        Storage::disk('public')->put('businesses/1/uploads/img2.jpg', 'jpg2');

        $business = Business::factory()->create(['status' => Business::STATUS_INGESTING]);
        $img1 = Source::factory()->create([
            'business_id' => $business->id,
            'type' => Source::TYPE_FILE,
            'path' => 'businesses/1/uploads/img1.jpg',
            'meta' => ['extension' => 'jpg'],
            'fetch_status' => Source::STATUS_PENDING,
        ]);
        $img2 = Source::factory()->create([
            'business_id' => $business->id,
            'type' => Source::TYPE_FILE,
            'path' => 'businesses/1/uploads/img2.jpg',
            'meta' => ['extension' => 'jpg'],
            'fetch_status' => Source::STATUS_PENDING,
        ]);
        $note1 = Source::factory()->create([
            'business_id' => $business->id,
            'type' => Source::TYPE_USER_INPUT,
            'raw_text' => 'We offer Hip-Hop and Salsa classes.',
            'fetch_status' => Source::STATUS_OK,
        ]);
        $note2 = Source::factory()->create([
            'business_id' => $business->id,
            'type' => Source::TYPE_USER_INPUT,
            'raw_text' => 'Call us at 9876543210.',
            'fetch_status' => Source::STATUS_OK,
        ]);

        $ai = Mockery::mock(AiClient::class);
        $ai->shouldReceive('generateJson')->once()->andReturn([
            'images' => [
                ['source_id' => $img1->id, 'alt_text' => 'Studio 1', 'visible_text' => ''],
                ['source_id' => $img2->id, 'alt_text' => 'Studio 2', 'visible_text' => ''],
            ],
        ]);
        $ai->shouldReceive('generateJson')->once()->andReturn([
            'facts' => [
                ['source_id' => $note1->id, 'key' => 'services', 'value' => 'Hip-Hop and Salsa', 'snippet' => 'We offer Hip-Hop and Salsa classes.', 'confidence' => 0.95],
                ['source_id' => $note2->id, 'key' => 'phone', 'value' => '9876543210', 'snippet' => 'Call us at 9876543210.', 'confidence' => 0.95],
            ],
        ]);
        $this->app->instance(AiClient::class, $ai);

        app(FileParser::class)->parseImageBatch(collect([$img1, $img2]));
        app(\App\Services\Facts\FactExtractor::class)->extractFromBatch(collect([$note1, $note2]));

        $this->assertEquals(Source::STATUS_OK, $img1->fresh()->fetch_status);
        $this->assertEquals('Studio 2', $img2->fresh()->meta['alt_text']);
        $this->assertDatabaseHas('facts', ['business_id' => $business->id, 'source_id' => $note1->id, 'key' => 'services']);
        $this->assertDatabaseHas('facts', ['business_id' => $business->id, 'source_id' => $note2->id, 'key' => 'phone']);
    }
}
