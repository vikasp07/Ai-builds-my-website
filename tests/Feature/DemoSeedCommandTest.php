<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Question;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeedCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seed_creates_both_businesses_with_provenance_and_demo_flags(): void
    {
        $this->artisan('demo:seed')->assertSuccessful();

        $ftb = Business::where('name', 'Feel The Beat Dance Academy')->firstOrFail();
        $jb = Business::where('name', 'Jimmy Boy')->firstOrFail();

        // Feel The Beat has disambiguation answered by default, missing timings/fees open, handle conflict open
        $this->assertEquals(
            Question::STATUS_ANSWERED,
            $ftb->questions()->where('type', Question::TYPE_DISAMBIGUATION)->firstOrFail()->status
        );
        $this->assertGreaterThanOrEqual(2, $ftb->questions()->where('type', Question::TYPE_MISSING)->where('status', Question::STATUS_OPEN)->count());

        // Jimmy Boy has conflicts OPEN by default
        $this->assertGreaterThanOrEqual(4, $jb->questions()->where('type', Question::TYPE_CONFLICT)->where('status', Question::STATUS_OPEN)->count());

        // All facts carry snippet provenance
        $this->assertTrue($ftb->facts->every(fn ($f) => filled($f->snippet) && $f->source_id !== null));
        $this->assertTrue($jb->facts->every(fn ($f) => filled($f->snippet) && $f->source_id !== null));

        // Seeded site has no demo banner and retains noindex
        $site = Site::where('business_id', $ftb->id)->firstOrFail();
        $this->assertFalse($site->is_demo);
        $this->assertTrue($site->noindex);
    }

    public function test_demo_seed_supports_fresh_questions_and_resolved_flags(): void
    {
        $this->artisan('demo:seed --fresh-questions --resolved')->assertSuccessful();

        $ftb = Business::where('name', 'Feel The Beat Dance Academy')->firstOrFail();
        $jb = Business::where('name', 'Jimmy Boy')->firstOrFail();

        $this->assertEquals(Business::STATUS_DISAMBIGUATION, $ftb->status);
        $this->assertEquals(
            Question::STATUS_OPEN,
            $ftb->questions()->where('type', Question::TYPE_DISAMBIGUATION)->firstOrFail()->status
        );

        $this->assertEquals(0, $jb->questions()->where('type', Question::TYPE_CONFLICT)->where('status', Question::STATUS_OPEN)->count());
        $jbSite = Site::where('business_id', $jb->id)->firstOrFail();
        $this->assertFalse($jbSite->is_demo);
        $this->assertTrue($jbSite->noindex);
    }
}
