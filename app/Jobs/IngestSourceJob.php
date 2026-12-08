<?php

namespace App\Jobs;

use App\Models\Business;
use App\Models\Question;
use App\Models\Source;
use App\Services\Ingestion\FileParser;
use App\Services\Ingestion\LinkFetcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class IngestSourceJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(
        public readonly int $sourceId,
    ) {}

    public function handle(LinkFetcher $linkFetcher, FileParser $fileParser): void
    {
        $source = Source::with('business')->find($this->sourceId);
        if (! $source) {
            return;
        }

        try {
            if ($source->type === Source::TYPE_FILE) {
                $result = $fileParser->parse($source);
            } elseif ($source->url !== null) {
                $result = $linkFetcher->fetch($source->url, $source->type);
            } else {
                $source->update([
                    'fetch_status' => filled($source->raw_text) ? Source::STATUS_OK : Source::STATUS_FAILED,
                    'meta' => array_merge($source->meta ?? [], filled($source->raw_text) ? [] : ['error' => 'No URL, file, or text content found.']),
                    'fetched_at' => now(),
                ]);
                $this->refreshBusinessStatus($source->business);

                return;
            }

            $source->update([
                'fetch_status' => $result['fetch_status'],
                'raw_text' => $result['raw_text'],
                'meta' => array_merge($source->meta ?? [], $result['meta']),
                'fetched_at' => now(),
            ]);

            if (in_array($result['fetch_status'], [Source::STATUS_BLOCKED, Source::STATUS_PARTIAL], true) && $source->url !== null) {
                $this->createBlockedSourceQuestion($source, $result['meta']['reason'] ?? null);
            }

            if (filled($source->raw_text)) {
                config('ai.ingestion_mode', 'sync') === 'sync'
                    ? ExtractFactsJob::dispatchSync($source->id)
                    : ExtractFactsJob::dispatch($source->id);
            }
        } catch (\Throwable $e) {
            $source->update([
                'fetch_status' => Source::STATUS_FAILED,
                'meta' => array_merge($source->meta ?? [], ['error' => 'Ingestion failed: '.$e->getMessage()]),
                'fetched_at' => now(),
            ]);
        }

        $this->refreshBusinessStatus($source->business);
    }

    private function createBlockedSourceQuestion(Source $source, ?string $reason): void
    {
        $exists = $source->business->questions()
            ->where('type', Question::TYPE_BLOCKED_SOURCE)
            ->where('status', Question::STATUS_OPEN)
            ->get()
            ->contains(fn (Question $q) => ($q->payload['source_id'] ?? null) === $source->id);

        if ($exists) {
            return;
        }

        $source->business->questions()->create([
            'type' => Question::TYPE_BLOCKED_SOURCE,
            'status' => Question::STATUS_OPEN,
            'payload' => [
                'source_id' => $source->id,
                'source_type' => $source->type,
                'url' => $source->url,
                'reason' => $reason ?? 'This page could not be read automatically.',
                'prompt' => "We couldn't read {$source->url} automatically. Please paste the bio, about text, hours, or key details from this page.",
            ],
        ]);
    }

    private function refreshBusinessStatus(Business $business): void
    {
        if ($business->status === Business::STATUS_DISAMBIGUATION) {
            return;
        }

        $hasPending = $business->sources()->where('fetch_status', Source::STATUS_PENDING)->exists();
        if (! $hasPending && $business->status === Business::STATUS_INGESTING) {
            $business->update(['status' => Business::STATUS_REVIEW]);
        }
    }
}
