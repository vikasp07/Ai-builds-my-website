<?php

namespace Tests\Feature;

use App\Contracts\AiClient;
use App\Jobs\IngestSourceJob;
use App\Models\Business;
use App\Models\Fact;
use App\Models\SiteSection;
use App\Models\Source;
use App\Models\User;
use App\Services\Generation\PostGenerationValidator;
use App\Services\Generation\SiteGenerator;
use App\Services\Ingestion\FileParser;
use App\Services\Ingestion\LinkFetcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class GoldenRuleAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_generation_refused_with_zero_or_insufficient_confirmed_facts(): void
    {
        $ai = Mockery::mock(AiClient::class);
        $ai->shouldNotReceive('generateJson');
        $this->app->instance(AiClient::class, $ai);

        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id]);

        // Zero facts
        $this->actingAs($user)
            ->post(route('businesses.generate', $business))
            ->assertRedirect(route('businesses.facts', $business))
            ->assertSessionHas('error');

        // Only name confirmed (still insufficient — missing services & contact/address)
        Fact::factory()->create([
            'business_id' => $business->id,
            'key' => 'name',
            'value' => ['value' => 'Incomplete Co'],
            'status' => Fact::STATUS_CONFIRMED,
        ]);

        $this->actingAs($user)
            ->post(route('businesses.generate', $business))
            ->assertRedirect(route('businesses.facts', $business))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('sites', 0);
    }

    public function test_validator_rejects_invented_phones_emails_urls_prices_years_addresses_and_hours(): void
    {
        $facts = collect([
            Fact::factory()->make([
                'key' => 'name',
                'value' => ['value' => 'Sunrise Bakery'],
                'snippet' => 'Sunrise Bakery',
                'status' => Fact::STATUS_CONFIRMED,
            ]),
        ]);

        $validator = new PostGenerationValidator();

        $result = $validator->validate([
            'heading' => 'Sunrise Bakery since 1995',
            'body' => 'Visit 42 Baker Street, Mumbai 400099. Open 9am to 8pm. Call +91 98200 99999 or email hi@fake.com or https://invented.example.com. Bread Rs. 150.',
        ], $facts, 'about');

        $this->assertFalse($result->passed);
        $joined = implode(' | ', $result->violations);
        $this->assertStringContainsString('Unverified phone number', $joined);
        $this->assertStringContainsString('Unverified email', $joined);
        $this->assertStringContainsString('Unverified URL', $joined);
        $this->assertStringContainsString('Unverified price', $joined);
        $this->assertStringContainsString('Unverified numeric/year claim', $joined);
        $this->assertStringContainsString('Unverified hours claim', $joined);
        $this->assertStringContainsString('Unverified address claim', $joined);
        $this->assertStringContainsString('Unverified postal/pin code', $joined);
    }

    public function test_testimonials_are_never_generated_unless_confirmed_fact_exists(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id, 'name' => 'No Reviews Co']);
        Fact::factory()->create(['business_id' => $business->id, 'key' => 'name', 'value' => ['value' => 'No Reviews Co'], 'status' => Fact::STATUS_CONFIRMED]);
        Fact::factory()->create(['business_id' => $business->id, 'key' => 'services', 'value' => ['value' => 'Consulting'], 'status' => Fact::STATUS_CONFIRMED]);
        Fact::factory()->create(['business_id' => $business->id, 'key' => 'phone', 'value' => ['value' => '555-0100'], 'status' => Fact::STATUS_CONFIRMED]);

        $ai = Mockery::mock(AiClient::class);
        $ai->shouldReceive('generateJson')->once()->andReturn([
            'sections' => [
                ['type' => 'hero', 'heading' => 'No Reviews Co', 'body' => 'Consulting services.', 'items' => [], 'fact_ids' => []],
                ['type' => 'testimonials', 'heading' => 'Reviews', 'body' => 'Best ever!', 'items' => ['5 stars!'], 'fact_ids' => []],
            ],
        ]);
        $this->app->instance(AiClient::class, $ai);

        $site = app(SiteGenerator::class)->generate($business);

        $this->assertFalse($site->sections()->where('type', 'testimonials')->exists());
        $this->assertTrue($site->sections()->where('type', 'hero')->exists());
    }

    public function test_image_alt_text_never_becomes_a_business_fact(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('businesses/1/uploads/cake.jpg', 'fake-jpg-bytes');

        $ai = Mockery::mock(AiClient::class);
        $ai->shouldReceive('generateJson')->once()->andReturn([
            'alt_text' => 'Freshly baked chocolate cake since 1990 costing $50',
            'visible_text' => '',
        ]);
        $this->app->instance(AiClient::class, $ai);

        $business = Business::factory()->create(['status' => Business::STATUS_INGESTING]);
        $source = Source::factory()->create([
            'business_id' => $business->id,
            'type' => Source::TYPE_FILE,
            'path' => 'businesses/1/uploads/cake.jpg',
            'meta' => ['extension' => 'jpg'],
            'fetch_status' => Source::STATUS_PENDING,
        ]);

        (new IngestSourceJob($source->id))->handle(app(LinkFetcher::class), app(FileParser::class));

        $this->assertDatabaseCount('facts', 0);
        $this->assertNull($source->fresh()->raw_text);
        $this->assertEquals('Freshly baked chocolate cake since 1990 costing $50', $source->fresh()->meta['alt_text']);
    }

    public function test_seeded_feel_the_beat_and_jimmy_boy_generation_contains_only_confirmed_numeric_claims(): void
    {
        $this->artisan('demo:seed --resolved')->assertSuccessful();

        $ftb = Business::where('name', 'Feel The Beat Dance Academy')->firstOrFail();
        $jb = Business::where('name', 'Jimmy Boy')->firstOrFail();

        $ai = Mockery::mock(AiClient::class);
        $ai->shouldReceive('generateJson')->once()->andReturn([
            'sections' => [
                [
                    'type' => 'hero',
                    'heading' => 'Feel The Beat Dance Academy',
                    'subheading' => '100% Stage Opportunity in Panvel',
                    'body' => 'Dance classes with Aniket Gaikwad at Panvel Khanda Colony Sec-08. Call 9768543439.',
                    'items' => [],
                    'cta_text' => 'Call 9768543439',
                    'fact_ids' => [],
                ],
            ],
        ]);
        $ai->shouldReceive('generateJson')->once()->andReturn([
            'sections' => [
                [
                    'type' => 'hero',
                    'heading' => 'Jimmy Boy',
                    'subheading' => 'Parsi/Irani cafe and bakery in Mumbai',
                    'body' => 'Mahim kitchen open 8am to 9pm. Call +91 86554 88110. Fort dine-in suspended June 2025.',
                    'items' => ['Near Johnson House, Pitamber Lane, Mahim West, Mumbai 400016'],
                    'cta_text' => 'Call +91 86554 88110',
                    'fact_ids' => [],
                ],
            ],
        ]);
        $this->app->instance(AiClient::class, $ai);

        $ftbSite = app(SiteGenerator::class)->generate($ftb);
        $jbSite = app(SiteGenerator::class)->generate($jb);

        foreach ([$ftbSite, $jbSite] as $site) {
            $site->sections->each(function (SiteSection $section) {
                $this->assertEmpty($section->content['_validation_warnings'] ?? [], "Section {$section->type} had unverified claims");
            });
        }
    }
}
