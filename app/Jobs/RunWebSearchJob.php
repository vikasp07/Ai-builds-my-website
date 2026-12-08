<?php

namespace App\Jobs;

use App\Contracts\SearchProvider;
use App\Models\Business;
use App\Models\Question;
use App\Models\Source;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RunWebSearchJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(
        public readonly int $businessId,
    ) {}

    public function handle(SearchProvider $searchProvider): void
    {
        $business = Business::find($this->businessId);
        if (! $business) {
            return;
        }

        $result = $searchProvider->searchBusiness($business->name, $business->city);

        if (count($result->candidates) > 1) {
            $hasOpenDisambiguation = $business->questions()
                ->where('type', Question::TYPE_DISAMBIGUATION)
                ->where('status', Question::STATUS_OPEN)
                ->exists();

            if (! $hasOpenDisambiguation) {
                $business->questions()->create([
                    'type' => Question::TYPE_DISAMBIGUATION,
                    'status' => Question::STATUS_OPEN,
                    'payload' => [
                        'prompt' => "We found multiple businesses matching \"{$business->name}\" in {$business->city}. Which one is yours?",
                        'candidates' => $result->candidates,
                        'raw_text' => $result->rawText,
                    ],
                ]);
            }

            $business->update(['status' => Business::STATUS_DISAMBIGUATION]);

            return;
        }

        if ($result->rawText !== '' || count($result->candidates) === 1) {
            $webSource = $business->sources()->updateOrCreate(
                ['type' => Source::TYPE_WEB_SEARCH],
                [
                    'fetch_status' => Source::STATUS_OK,
                    'raw_text' => $result->rawText,
                    'meta' => array_merge($result->meta, ['candidates' => $result->candidates]),
                    'fetched_at' => now(),
                ],
            );

            if (filled($webSource->raw_text)) {
                config('ai.ingestion_mode', 'sync') === 'sync'
                    ? ExtractFactsJob::dispatchSync($webSource->id)
                    : ExtractFactsJob::dispatch($webSource->id);
            }
        } elseif (($result->meta['error'] ?? false) === true) {
            $business->sources()->updateOrCreate(
                ['type' => Source::TYPE_WEB_SEARCH],
                [
                    'fetch_status' => Source::STATUS_PARTIAL,
                    'raw_text' => null,
                    'meta' => array_merge($result->meta, [
                        'reason' => $result->meta['reason'] ?? 'Web search returned no usable results. Please paste your website or social links manually.',
                    ]),
                    'fetched_at' => now(),
                ],
            );
        }

        $hasPending = $business->sources()->where('fetch_status', Source::STATUS_PENDING)->exists();
        if (! $hasPending && $business->status === Business::STATUS_INGESTING) {
            $business->update(['status' => Business::STATUS_REVIEW]);
        }
    }
}
