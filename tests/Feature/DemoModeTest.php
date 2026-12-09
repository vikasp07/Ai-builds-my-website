<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Site;
use App\Models\SiteSection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_site_never_shows_demo_banner_and_respects_noindex_meta(): void
    {
        $site = Site::factory()->create([
            'slug' => 'demo-sample-site',
            'status' => Site::STATUS_PUBLISHED,
            'is_demo' => true,
            'noindex' => true,
        ]);

        SiteSection::factory()->create([
            'site_id' => $site->id,
            'type' => 'hero',
            'content' => ['heading' => 'Sample Biz'],
            'visible' => true,
        ]);

        $this->get(route('public.site', $site->slug))
            ->assertOk()
            ->assertDontSee('Demo / unofficial sample site, not affiliated with the business')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_owner_can_toggle_demo_and_noindex_flags_in_site_settings(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id]);
        $site = Site::factory()->create([
            'business_id' => $business->id,
            'slug' => 'my-real-biz',
            'status' => Site::STATUS_PUBLISHED,
            'is_demo' => true,
            'noindex' => true,
        ]);
        SiteSection::factory()->create(['site_id' => $site->id, 'type' => 'hero', 'visible' => true]);

        $this->actingAs($user)
            ->patch(route('businesses.site.settings', $business), [
                'slug' => 'my-real-biz',
                'palette' => 'indigo',
                // checkboxes omitted -> false
            ])
            ->assertRedirect(route('businesses.site.edit', $business));

        $site->refresh();
        $this->assertFalse($site->is_demo);
        $this->assertFalse($site->noindex);

        $this->get(route('public.site', $site->slug))
            ->assertOk()
            ->assertDontSee('Demo / unofficial sample site, not affiliated with the business')
            ->assertDontSee('<meta name="robots" content="noindex, nofollow">', false);
    }
}
