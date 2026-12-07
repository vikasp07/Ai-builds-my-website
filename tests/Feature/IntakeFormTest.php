<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Source;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IntakeFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_business_with_links_notes_and_files(): void
    {
        Queue::fake();
        Storage::fake('public');
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/businesses', [
            'name' => 'Green Leaf Cafe',
            'city' => 'Portland',
            'notes' => 'Organic coffee and pastries.',
            'google_listing_url' => 'https://maps.app.goo.gl/abc123',
            'links' => ['https://instagram.com/greenleafcafe', 'https://greenleaf.example.com'],
            'files' => [
                UploadedFile::fake()->image('storefront.jpg'),
                UploadedFile::fake()->create('menu.csv', 10, 'text/csv'),
            ],
        ]);

        $business = Business::where('name', 'Green Leaf Cafe')->firstOrFail();
        $response->assertRedirect(route('businesses.show', $business));

        $this->assertEquals(6, $business->sources()->count());
        $this->assertDatabaseHas('sources', [
            'business_id' => $business->id,
            'type' => Source::TYPE_SOCIAL_LINK,
            'url' => 'https://instagram.com/greenleafcafe',
        ]);
        $this->assertDatabaseHas('sources', [
            'business_id' => $business->id,
            'type' => Source::TYPE_GOOGLE_LISTING,
            'url' => 'https://maps.app.goo.gl/abc123',
        ]);

        $fileSources = $business->sources()->where('type', Source::TYPE_FILE)->get();
        $this->assertCount(2, $fileSources);
        foreach ($fileSources as $fileSource) {
            Storage::disk('public')->assertExists($fileSource->path);
        }
    }

    public function test_invalid_file_type_and_bad_url_are_rejected(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/businesses', [
            'name' => 'Bad Input Co',
            'city' => 'Seattle',
            'links' => ['not-a-valid-url'],
            'files' => [
                UploadedFile::fake()->create('script.php', 5, 'application/x-php'),
            ],
        ]);

        $response->assertSessionHasErrors(['links.0', 'files.0']);
        $this->assertDatabaseCount('businesses', 0);
    }

    public function test_user_cannot_view_another_users_business(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($other)
            ->get(route('businesses.show', $business))
            ->assertForbidden();
    }
}
