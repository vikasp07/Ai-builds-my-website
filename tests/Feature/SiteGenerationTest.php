<?php

namespace Tests\Feature;

use App\Contracts\AiClient;
use App\Models\Business;
use App\Models\Fact;
use App\Models\Question;
use App\Models\Site;
use App\Models\User;
use App\Services\Generation\PostGenerationValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class SiteGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_post_generation_validator_catches_unverified_claims(): void
    {
        $facts = collect([
            Fact::factory()->make([
                'key' => 'phone',
                'value' => ['value' => '(512) 555-0142'],
                'snippet' => 'Call (512) 555-0142',
                'status' => Fact::STATUS_CONFIRMED,
            ]),
        ]);

        $validator = new PostGenerationValidator();

        $clean = $validator->validate([
            'heading' => 'Sunrise Bakery',
            'body' => 'Call us at (512) 555-0142.',
        ], $facts, 'contact');
        $this->assertTrue($clean->passed);

        $hallucinated = $validator->validate([
            'heading' => 'Established 1985',
            'body' => 'Call (512) 555-9999 or email fake@invented.com. Croissants $4.50.',
        ], $facts, 'about');
        $this->assertFalse($hallucinated->passed);
        $this->assertCount(4, $hallucinated->violations);
    }

    public function test_generation_is_blocked_when_conflict_or_disambiguation_questions_are_open(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id]);
        Question::factory()->create([
            'business_id' => $business->id,
            'type' => Question::TYPE_CONFLICT,
            'status' => Question::STATUS_OPEN,
        ]);

        $this->actingAs($user)
            ->post(route('businesses.generate', $business))
            ->assertRedirect(route('businesses.facts', $business))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('sites', 0);
    }

    public function test_generation_uses_only_confirmed_facts_and_creates_site_sections_and_version(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create([
            'user_id' => $user->id,
            'name' => 'Sunrise Bakery',
            'city' => 'Austin',
        ]);

        Fact::factory()->create([
            'business_id' => $business->id,
            'key' => 'name',
            'value' => ['value' => 'Sunrise Bakery'],
            'status' => Fact::STATUS_USER_PROVIDED,
        ]);
        Fact::factory()->create([
            'business_id' => $business->id,
            'key' => 'services',
            'value' => ['value' => 'Sourdough and pastries'],
            'status' => Fact::STATUS_CONFIRMED,
        ]);
        $confirmed = Fact::factory()->create([
            'business_id' => $business->id,
            'key' => 'phone',
            'value' => ['value' => '(512) 555-0142'],
            'status' => Fact::STATUS_CONFIRMED,
        ]);
        Fact::factory()->create([
            'business_id' => $business->id,
            'key' => 'email',
            'value' => ['value' => 'unconfirmed@example.com'],
            'status' => Fact::STATUS_PENDING, // Must NOT be sent to AI
        ]);

        $ai = Mockery::mock(AiClient::class);
        $ai->shouldReceive('generateJson')
            ->once()
            ->withArgs(function (string $system, string $userPrompt) {
                return str_contains($userPrompt, '(512) 555-0142')
                    && ! str_contains($userPrompt, 'unconfirmed@example.com');
            })
            ->andReturn([
                'sections' => [
                    [
                        'type' => 'hero',
                        'heading' => 'Sunrise Bakery',
                        'subheading' => 'Serving Austin',
                        'body' => 'Reach us at (512) 555-0142.',
                        'items' => [],
                        'cta_text' => 'Call Now',
                        'fact_ids' => [$confirmed->id],
                    ],
                ],
            ]);
        $this->app->instance(AiClient::class, $ai);

        $this->actingAs($user)
            ->post(route('businesses.generate', $business))
            ->assertRedirect(route('businesses.site.edit', $business));

        $site = Site::where('business_id', $business->id)->firstOrFail();
        $this->assertEquals('sunrise-bakery-austin', $site->slug);
        $this->assertEquals(1, $site->sections()->count());
        $this->assertEquals(1, $site->versions()->count());
    }
}
