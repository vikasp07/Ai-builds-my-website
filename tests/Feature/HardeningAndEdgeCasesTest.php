<?php

namespace Tests\Feature;

use App\Contracts\AiClient;
use App\Jobs\ExtractFactsJob;
use App\Models\Business;
use App\Models\Fact;
use App\Models\Question;
use App\Models\Site;
use App\Models\SiteSection;
use App\Models\Source;
use App\Models\User;
use App\Services\Facts\FactExtractor;
use App\Services\Facts\FactReconciler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Tests\TestCase;

class HardeningAndEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_site_escapes_script_tags_in_section_content(): void
    {
        $site = Site::factory()->create([
            'slug' => 'xss-test-site',
            'status' => Site::STATUS_PUBLISHED,
        ]);

        SiteSection::factory()->create([
            'site_id' => $site->id,
            'type' => 'hero',
            'content' => [
                'heading' => '<script>alert("xss")</script>Safe Title',
                'body' => '<img src=x onerror=alert(1)>',
            ],
            'visible' => true,
        ]);

        $response = $this->get(route('public.site', $site->slug));
        $response->assertOk()
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);
    }

    public function test_adding_new_source_merges_facts_and_triggers_conflict_on_disagreement(): void
    {
        $business = Business::factory()->create();
        $source1 = Source::factory()->create([
            'business_id' => $business->id,
            'raw_text' => 'Call us at 555-0100.',
        ]);

        Fact::factory()->create([
            'business_id' => $business->id,
            'source_id' => $source1->id,
            'key' => 'phone',
            'value' => ['value' => '555-0100'],
            'status' => Fact::STATUS_CONFIRMED,
        ]);

        $source2 = Source::factory()->create([
            'business_id' => $business->id,
            'raw_text' => 'New number: 555-9999.',
        ]);

        $ai = Mockery::mock(AiClient::class);
        $ai->shouldReceive('generateJson')->once()->andReturn([
            'facts' => [[
                'key' => 'phone',
                'value' => '555-9999',
                'snippet' => 'New number: 555-9999.',
                'confidence' => 0.9,
            ]],
        ]);
        $this->app->instance(AiClient::class, $ai);

        (new ExtractFactsJob($source2->id))->handle(app(FactExtractor::class), app(FactReconciler::class));

        $this->assertEquals(2, Fact::where('business_id', $business->id)->where('key', 'phone')->count());
        $this->assertDatabaseHas('questions', [
            'business_id' => $business->id,
            'type' => Question::TYPE_CONFLICT,
            'status' => Question::STATUS_OPEN,
        ]);
    }

    public function test_extraction_error_is_shown_and_retry_dispatches_job(): void
    {
        Queue::fake([ExtractFactsJob::class]);

        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id]);
        $source = Source::factory()->create([
            'business_id' => $business->id,
            'fetch_status' => Source::STATUS_OK,
            'meta' => ['extraction_error' => 'AI service rate limit reached.'],
        ]);

        $this->actingAs($user)
            ->get(route('businesses.show', $business))
            ->assertOk()
            ->assertSee('AI service rate limit reached.')
            ->assertSee('Retry Extraction');

        $this->actingAs($user)
            ->post(route('businesses.sources.extract', [$business, $source]))
            ->assertRedirect();

        Queue::assertPushed(ExtractFactsJob::class);
    }

    public function test_generate_endpoint_is_rate_limited(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id]);
        Question::factory()->create([
            'business_id' => $business->id,
            'type' => Question::TYPE_CONFLICT,
            'status' => Question::STATUS_OPEN,
        ]);

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($user)->post(route('businesses.generate', $business));
        }

        $this->actingAs($user)
            ->post(route('businesses.generate', $business))
            ->assertStatus(429);
    }
}
