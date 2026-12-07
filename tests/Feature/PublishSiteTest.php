<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Site;
use App\Models\SiteSection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublishSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_draft_site_is_not_publicly_accessible(): void
    {
        $site = Site::factory()->create([
            'slug' => 'draft-bakery',
            'status' => Site::STATUS_DRAFT,
        ]);

        $this->get(route('public.site', $site->slug))->assertNotFound();
    }

    public function test_owner_can_publish_and_unpublish_site_with_seo_and_visible_sections(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create([
            'user_id' => $user->id,
            'name' => 'Sunrise Bakery',
            'city' => 'Austin',
        ]);
        $site = Site::factory()->create([
            'business_id' => $business->id,
            'slug' => 'sunrise-bakery',
            'status' => Site::STATUS_DRAFT,
        ]);

        SiteSection::factory()->create([
            'site_id' => $site->id,
            'type' => 'hero',
            'content' => ['heading' => 'Sunrise Bakery', 'subheading' => 'Fresh bread in Austin'],
            'visible' => true,
            'position' => 1,
        ]);
        SiteSection::factory()->create([
            'site_id' => $site->id,
            'type' => 'about',
            'content' => ['heading' => 'Hidden Section'],
            'visible' => false,
            'position' => 2,
        ]);

        $this->actingAs($user)
            ->post(route('businesses.site.publish', $business))
            ->assertRedirect(route('businesses.site.edit', $business));

        $response = $this->get(route('public.site', $site->slug));
        $response->assertOk()
            ->assertSee('Sunrise Bakery')
            ->assertSee('<meta name="description"', false)
            ->assertSee('<meta property="og:title"', false)
            ->assertDontSee('Hidden Section');

        $this->actingAs($user)
            ->post(route('businesses.site.unpublish', $business))
            ->assertRedirect(route('businesses.site.edit', $business));

        $this->get(route('public.site', $site->slug))->assertNotFound();
    }

    public function test_owner_can_update_slug_and_theme_palette(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id]);
        $site = Site::factory()->create([
            'business_id' => $business->id,
            'slug' => 'old-slug',
            'status' => Site::STATUS_PUBLISHED,
        ]);

        $this->actingAs($user)
            ->patch(route('businesses.site.settings', $business), [
                'slug' => 'new-custom-slug',
                'palette' => 'emerald',
            ])
            ->assertRedirect(route('businesses.site.edit', $business));

        $site->refresh();
        $this->assertEquals('new-custom-slug', $site->slug);
        $this->assertEquals('emerald', $site->theme['palette']);
    }
}
