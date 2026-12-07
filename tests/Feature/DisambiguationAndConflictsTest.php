<?php

namespace Tests\Feature;

use App\Jobs\ExtractFactsJob;
use App\Models\Business;
use App\Models\Fact;
use App\Models\Question;
use App\Models\Source;
use App\Models\User;
use App\Services\Facts\FactReconciler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class DisambiguationAndConflictsTest extends TestCase
{
    use RefreshDatabase;

    public function test_conflict_detection_creates_question_and_user_can_resolve_it(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id]);
        $sourceA = Source::factory()->create(['business_id' => $business->id, 'url' => 'https://a.example.com']);
        $sourceB = Source::factory()->create(['business_id' => $business->id, 'url' => 'https://b.example.com']);

        $factA = Fact::factory()->create([
            'business_id' => $business->id,
            'source_id' => $sourceA->id,
            'key' => 'phone',
            'value' => ['value' => '555-1111'],
            'status' => Fact::STATUS_PENDING,
        ]);
        $factB = Fact::factory()->create([
            'business_id' => $business->id,
            'source_id' => $sourceB->id,
            'key' => 'phone',
            'value' => ['value' => '555-2222'],
            'status' => Fact::STATUS_PENDING,
        ]);

        app(FactReconciler::class)->reconcile($business);

        $this->assertEquals(Fact::STATUS_CONFLICT, $factA->fresh()->status);
        $this->assertEquals(Fact::STATUS_CONFLICT, $factB->fresh()->status);
        $this->assertTrue($business->hasBlockingQuestions());

        $question = $business->questions()->where('type', Question::TYPE_CONFLICT)->firstOrFail();

        $this->actingAs($user)
            ->post(route('businesses.questions.answer', [$business, $question]), [
                'resolution' => 'fact:'.$factA->id,
            ])
            ->assertRedirect(route('businesses.facts', $business));

        $this->assertEquals(Fact::STATUS_CONFIRMED, $factA->fresh()->status);
        $this->assertEquals(Fact::STATUS_REJECTED, $factB->fresh()->status);
        $this->assertEquals(Question::STATUS_ANSWERED, $question->fresh()->status);
    }

    public function test_missing_info_detection_creates_questions_for_required_fields(): void
    {
        $business = Business::factory()->create();

        app(FactReconciler::class)->reconcile($business);

        $openKeys = $business->questions()
            ->where('type', Question::TYPE_MISSING)
            ->where('status', Question::STATUS_OPEN)
            ->get()
            ->pluck('payload.key')
            ->all();

        $this->assertContains('services', $openKeys);
        $this->assertContains('phone', $openKeys);
        $this->assertContains('address', $openKeys);
    }

    public function test_disambiguation_candidate_picking_resolves_question_and_adds_facts(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create([
            'user_id' => $user->id,
            'status' => Business::STATUS_DISAMBIGUATION,
        ]);

        $question = Question::factory()->create([
            'business_id' => $business->id,
            'type' => Question::TYPE_DISAMBIGUATION,
            'status' => Question::STATUS_OPEN,
            'payload' => [
                'prompt' => 'Pick one',
                'candidates' => [
                    ['name' => 'Sunrise Bakery', 'address' => '100 Main St', 'url' => 'https://sunrise.example.com', 'snippet' => 'Bakery'],
                    ['name' => 'Sunrise Bakery 2', 'address' => '200 Oak St', 'url' => 'https://sunrise2.example.com', 'snippet' => 'Cafe'],
                ],
            ],
        ]);

        $this->actingAs($user)
            ->post(route('businesses.questions.answer', [$business, $question]), [
                'choice' => '0',
            ])
            ->assertRedirect(route('businesses.facts', $business));

        $this->assertEquals(Question::STATUS_ANSWERED, $question->fresh()->status);
        $this->assertEquals(Business::STATUS_REVIEW, $business->fresh()->status);
        $this->assertDatabaseHas('facts', [
            'business_id' => $business->id,
            'key' => 'address',
            'status' => Fact::STATUS_CONFIRMED,
        ]);
    }

    public function test_answering_blocked_source_question_creates_user_input_source_and_queues_extraction(): void
    {
        Queue::fake([ExtractFactsJob::class]);

        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id]);
        $question = Question::factory()->create([
            'business_id' => $business->id,
            'type' => Question::TYPE_BLOCKED_SOURCE,
            'status' => Question::STATUS_OPEN,
            'payload' => [
                'url' => 'https://instagram.com/sunrise',
                'prompt' => 'Paste bio',
            ],
        ]);

        $this->actingAs($user)
            ->post(route('businesses.questions.answer', [$business, $question]), [
                'pasted_text' => 'Open daily 7am-3pm. Call 512-555-0199.',
            ])
            ->assertRedirect(route('businesses.facts', $business));

        $this->assertEquals(Question::STATUS_ANSWERED, $question->fresh()->status);
        $this->assertDatabaseHas('sources', [
            'business_id' => $business->id,
            'type' => Source::TYPE_USER_INPUT,
            'raw_text' => 'Open daily 7am-3pm. Call 512-555-0199.',
        ]);
        Queue::assertPushed(ExtractFactsJob::class);
    }
}
