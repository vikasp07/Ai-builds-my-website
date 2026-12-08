<?php

namespace App\Http\Controllers;

use App\Jobs\ExtractFactsJob;
use App\Models\Business;
use App\Models\Fact;
use App\Models\Question;
use App\Models\Source;
use App\Services\Facts\FactReconciler;
use App\Services\Generation\GenerationGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FactSheetController extends Controller
{
    public function show(Business $business, FactReconciler $reconciler, GenerationGuard $guard): View
    {
        abort_unless($business->user_id === Auth::id(), 403);

        $reconciler->reconcile($business);
        $business->load(['sources', 'facts.source', 'questions', 'site']);

        $openQuestions = $business->questions->where('status', Question::STATUS_OPEN);
        $readiness = $guard->evaluate($business);
        $blockingCount = $openQuestions
            ->whereIn('type', [Question::TYPE_DISAMBIGUATION, Question::TYPE_CONFLICT])
            ->count();

        return view('businesses.facts', compact('business', 'openQuestions', 'blockingCount', 'readiness'));
    }

    public function answerQuestion(
        Request $request,
        Business $business,
        Question $question,
        FactReconciler $reconciler,
    ): RedirectResponse {
        abort_unless($business->user_id === Auth::id() && $question->business_id === $business->id, 403);

        match ($question->type) {
            Question::TYPE_DISAMBIGUATION => $this->handleDisambiguation($request, $business, $question),
            Question::TYPE_CONFLICT => $this->handleConflict($request, $business, $question),
            Question::TYPE_MISSING => $this->handleMissing($request, $business, $question),
            Question::TYPE_BLOCKED_SOURCE => $this->handleBlockedSource($request, $business, $question),
            default => abort(422, 'Unsupported question type.'),
        };

        $reconciler->reconcile($business);

        return redirect()
            ->route('businesses.facts', $business)
            ->with('status', 'Answer saved and fact sheet updated.');
    }

    public function updateFactStatus(
        Request $request,
        Business $business,
        Fact $fact,
        FactReconciler $reconciler,
    ): RedirectResponse {
        abort_unless($business->user_id === Auth::id() && $fact->business_id === $business->id, 403);

        $validated = $request->validate([
            'status' => ['required', 'in:confirmed,rejected'],
        ]);

        $fact->update(['status' => $validated['status']]);
        $reconciler->reconcile($business);

        return redirect()
            ->route('businesses.facts', $business)
            ->with('status', 'Fact status updated.');
    }

    public function storeFact(Request $request, Business $business, FactReconciler $reconciler): RedirectResponse
    {
        abort_unless($business->user_id === Auth::id(), 403);

        $validated = $request->validate([
            'key' => ['required', 'string', 'max:60'],
            'value' => ['required', 'string', 'max:2000'],
        ]);

        $business->facts()->create([
            'key' => Str::snake(trim($validated['key'])),
            'value' => ['value' => trim($validated['value'])],
            'snippet' => 'Provided directly by business owner',
            'confidence' => 1.0,
            'status' => Fact::STATUS_USER_PROVIDED,
        ]);

        $reconciler->reconcile($business);

        return redirect()
            ->route('businesses.facts', $business)
            ->with('status', 'Custom fact added.');
    }

    private function handleDisambiguation(Request $request, Business $business, Question $question): void
    {
        $validated = $request->validate([
            'choice' => ['required', 'string'],
        ]);

        $candidates = $question->payload['candidates'] ?? [];
        $choice = $validated['choice'];

        if ($choice !== 'none' && isset($candidates[(int) $choice])) {
            $picked = $candidates[(int) $choice];
            $lines = array_filter([
                isset($picked['name']) ? "Name: {$picked['name']}" : null,
                isset($picked['address']) ? "Address: {$picked['address']}" : null,
                isset($picked['url']) ? "Website: {$picked['url']}" : null,
                isset($picked['snippet']) ? "Details: {$picked['snippet']}" : null,
            ]);

            $source = $business->sources()->create([
                'type' => Source::TYPE_WEB_SEARCH,
                'url' => $picked['url'] ?? null,
                'fetch_status' => Source::STATUS_OK,
                'raw_text' => implode("\n", $lines),
                'meta' => ['picked_candidate' => $picked],
                'fetched_at' => now(),
            ]);

            if (! empty($picked['address'])) {
                $business->facts()->create([
                    'source_id' => $source->id,
                    'key' => 'address',
                    'value' => ['value' => $picked['address']],
                    'snippet' => "Selected listing: {$picked['address']}",
                    'confidence' => 1.0,
                    'status' => Fact::STATUS_CONFIRMED,
                ]);
            }

            if (! empty($picked['url'])) {
                $business->facts()->create([
                    'source_id' => $source->id,
                    'key' => 'website',
                    'value' => ['value' => $picked['url']],
                    'snippet' => "Selected listing: {$picked['url']}",
                    'confidence' => 1.0,
                    'status' => Fact::STATUS_CONFIRMED,
                ]);
            }
        }

        $question->update([
            'status' => Question::STATUS_ANSWERED,
            'answer' => ['choice' => $choice],
        ]);

        if ($business->status === Business::STATUS_DISAMBIGUATION) {
            $business->update(['status' => Business::STATUS_REVIEW]);
        }
    }

    private function handleConflict(Request $request, Business $business, Question $question): void
    {
        $validated = $request->validate([
            'resolution' => ['required', 'string'], // 'fact:<id>' | 'keep_both' | 'custom'
            'custom_value' => ['nullable', 'string', 'max:2000'],
        ]);

        $key = (string) ($question->payload['key'] ?? '');
        $optionIds = collect($question->payload['options'] ?? [])->pluck('fact_id')->filter()->all();
        $resolution = $validated['resolution'];

        if ($resolution === 'keep_both') {
            $business->facts()->whereIn('id', $optionIds)->update(['status' => Fact::STATUS_CONFIRMED]);
        } elseif ($resolution === 'custom') {
            $custom = trim((string) ($validated['custom_value'] ?? ''));
            abort_if($custom === '', 422, 'Please enter a custom value.');

            $business->facts()->whereIn('id', $optionIds)->update(['status' => Fact::STATUS_REJECTED]);
            $business->facts()->create([
                'key' => $key,
                'value' => ['value' => $custom],
                'snippet' => 'Resolved manually by business owner',
                'confidence' => 1.0,
                'status' => Fact::STATUS_USER_PROVIDED,
            ]);
        } elseif (str_starts_with($resolution, 'fact:')) {
            $chosenId = (int) substr($resolution, 5);
            abort_unless(in_array($chosenId, $optionIds, true), 422, 'Invalid conflict choice.');

            $business->facts()->whereIn('id', $optionIds)->where('id', '!=', $chosenId)->update(['status' => Fact::STATUS_REJECTED]);
            $business->facts()->where('id', $chosenId)->update(['status' => Fact::STATUS_CONFIRMED]);
        }

        $question->update([
            'status' => Question::STATUS_ANSWERED,
            'answer' => [
                'resolution' => $resolution,
                'custom_value' => $validated['custom_value'] ?? null,
            ],
        ]);
    }

    private function handleMissing(Request $request, Business $business, Question $question): void
    {
        $validated = $request->validate([
            'value' => ['required', 'string', 'max:2000'],
        ]);

        $key = (string) ($question->payload['key'] ?? 'about');

        $business->facts()->create([
            'key' => $key,
            'value' => ['value' => trim($validated['value'])],
            'snippet' => 'Provided directly by business owner',
            'confidence' => 1.0,
            'status' => Fact::STATUS_USER_PROVIDED,
        ]);

        $question->update([
            'status' => Question::STATUS_ANSWERED,
            'answer' => ['value' => trim($validated['value'])],
        ]);
    }

    private function handleBlockedSource(Request $request, Business $business, Question $question): void
    {
        $validated = $request->validate([
            'pasted_text' => ['required', 'string', 'max:10000'],
        ]);

        $source = $business->sources()->create([
            'type' => Source::TYPE_USER_INPUT,
            'url' => $question->payload['url'] ?? null,
            'fetch_status' => Source::STATUS_OK,
            'raw_text' => trim($validated['pasted_text']),
            'meta' => ['label' => 'Manual paste for blocked source', 'original_source_id' => $question->payload['source_id'] ?? null],
            'fetched_at' => now(),
        ]);

        ExtractFactsJob::dispatch($source->id);

        $question->update([
            'status' => Question::STATUS_ANSWERED,
            'answer' => ['source_id' => $source->id],
        ]);
    }
}
