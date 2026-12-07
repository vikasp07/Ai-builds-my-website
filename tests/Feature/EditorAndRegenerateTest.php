<?php

namespace Tests\Feature;

use App\Contracts\AiClient;
use App\Models\Business;
use App\Models\Fact;
use App\Models\Site;
use App\Models\SiteSection;
use App\Models\SiteVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class EditorAndRegenerateTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_edit_section_inline_and_create_version(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id]);
        $site = Site::factory()->create(['business_id' => $business->id]);
        $section = SiteSection::factory()->create([
            'site_id' => $site->id,
            'type' => 'hero',
            'content' => ['heading' => 'Old Heading', 'body' => 'Old body'],
        ]);

        $this->actingAs($user)
            ->patch(route('businesses.site.sections.update', [$business, $section]), [
                'heading' => 'New Heading',
                'subheading' => 'Sub',
                'body' => 'Updated body',
                'items_text' => "Item 1\nItem 2",
                'cta_text' => 'Call',
                'visible' => '1',
                'locked' => '1',
            ])
            ->assertRedirect(route('businesses.site.edit', $business));

        $section->refresh();
        $this->assertEquals('New Heading', $section->content['heading']);
        $this->assertEquals(['Item 1', 'Item 2'], $section->content['items']);
        $this->assertTrue($section->locked);
        $this->assertDatabaseHas('site_versions', [
            'site_id' => $site->id,
            'reason' => 'Edited hero section',
        ]);
    }

    public function test_locked_section_cannot_be_regenerated(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id]);
        $site = Site::factory()->create(['business_id' => $business->id]);
        $section = SiteSection::factory()->create([
            'site_id' => $site->id,
            'locked' => true,
        ]);

        $this->actingAs($user)
            ->post(route('businesses.site.sections.regenerate', [$business, $section]), [
                'instruction' => 'make it formal',
            ])
            ->assertRedirect(route('businesses.site.edit', $business))
            ->assertSessionHas('error');
    }

    public function test_unlocked_section_can_be_regenerated_with_instruction(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id, 'name' => 'Sunrise Bakery']);
        $fact = Fact::factory()->create([
            'business_id' => $business->id,
            'key' => 'phone',
            'value' => ['value' => '555-0142'],
            'status' => Fact::STATUS_CONFIRMED,
        ]);
        $site = Site::factory()->create(['business_id' => $business->id]);
        $section = SiteSection::factory()->create([
            'site_id' => $site->id,
            'type' => 'about',
            'locked' => false,
        ]);

        $ai = Mockery::mock(AiClient::class);
        $ai->shouldReceive('generateJson')
            ->once()
            ->withArgs(fn (string $sys, string $userPrompt) => str_contains($userPrompt, 'make it more formal'))
            ->andReturn([
                'type' => 'about',
                'heading' => 'About Sunrise Bakery',
                'subheading' => '',
                'body' => 'Contact our team at 555-0142.',
                'items' => [],
                'cta_text' => '',
                'fact_ids' => [$fact->id],
            ]);
        $this->app->instance(AiClient::class, $ai);

        $this->actingAs($user)
            ->post(route('businesses.site.sections.regenerate', [$business, $section]), [
                'instruction' => 'make it more formal',
            ])
            ->assertRedirect(route('businesses.site.edit', $business));

        $this->assertEquals('About Sunrise Bakery', $section->fresh()->content['heading']);
    }

    public function test_user_can_restore_previous_site_version(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id]);
        $site = Site::factory()->create(['business_id' => $business->id]);
        $section = SiteSection::factory()->create([
            'site_id' => $site->id,
            'type' => 'hero',
            'content' => ['heading' => 'Current Heading'],
        ]);

        $version = SiteVersion::factory()->create([
            'site_id' => $site->id,
            'snapshot' => [
                'sections' => [[
                    'type' => 'hero',
                    'content' => ['heading' => 'Original Heading'],
                    'fact_ids' => [],
                    'position' => 1,
                    'locked' => false,
                    'visible' => true,
                ]],
            ],
            'reason' => 'Initial',
        ]);

        $this->actingAs($user)
            ->post(route('businesses.site.versions.restore', [$business, $version]))
            ->assertRedirect(route('businesses.site.edit', $business));

        $this->assertEquals('Original Heading', $site->sections()->first()->content['heading']);
    }
}
