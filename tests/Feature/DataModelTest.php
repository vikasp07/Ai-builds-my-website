<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Fact;
use App\Models\Question;
use App\Models\Site;
use App\Models\SiteSection;
use App\Models\SiteVersion;
use App\Models\Source;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_business_relationships_and_casts_work(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id]);
        $source = Source::factory()->create(['business_id' => $business->id]);
        $fact = Fact::factory()->create([
            'business_id' => $business->id,
            'source_id' => $source->id,
            'status' => Fact::STATUS_CONFIRMED,
        ]);
        $question = Question::factory()->create(['business_id' => $business->id]);
        $site = Site::factory()->create(['business_id' => $business->id]);
        $section = SiteSection::factory()->create([
            'site_id' => $site->id,
            'fact_ids' => [$fact->id],
        ]);
        $version = SiteVersion::factory()->create(['site_id' => $site->id]);

        $this->assertTrue($user->businesses->contains($business));
        $this->assertTrue($business->sources->contains($source));
        $this->assertTrue($business->facts->contains($fact));
        $this->assertTrue($business->questions->contains($question));
        $this->assertEquals($site->id, $business->site->id);
        $this->assertTrue($site->sections->contains($section));
        $this->assertTrue($site->versions->contains($version));
        $this->assertTrue($fact->isUsableForGeneration());
        $this->assertEquals([$fact->id], $section->fact_ids);
    }

    public function test_database_seeder_populates_demo_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', ['email' => 'demo@example.com']);
        $this->assertDatabaseHas('businesses', ['name' => 'Sunrise Bakery', 'city' => 'Austin']);
        $this->assertDatabaseHas('sites', ['slug' => 'sunrise-bakery-austin']);
    }
}
