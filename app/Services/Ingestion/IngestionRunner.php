<?php

namespace App\Services\Ingestion;

use App\Exceptions\AiException;
use App\Jobs\ExtractFactsJob;
use App\Jobs\IngestSourceJob;
use App\Jobs\RunWebSearchJob;
use App\Models\Business;
use App\Models\Source;
use App\Services\Facts\FactExtractor;
use App\Services\Facts\FactReconciler;
use Illuminate\Support\Collection;

class IngestionRunner
{
    public function __construct(
        private readonly FactReconciler $reconciler,
        private readonly FileParser $fileParser,
        private readonly LinkFetcher $linkFetcher,
        private readonly FactExtractor $extractor,
    ) {}

    /**
     * Dispatch or synchronously run ingestion/extraction for newly registered sources.
     * In sync mode, batches images and fact extraction to minimize Gemini API calls & tokens.
     *
     * @param  array<int, Source>  $sources
     */
    public function runForSources(Business $business, array $sources, bool $includeWebSearch = false): void
    {
        $sync = config('ai.ingestion_mode', 'sync') === 'sync';

        if (! $sync) {
            foreach ($sources as $source) {
                if ($source->fetch_status === Source::STATUS_PENDING) {
                    IngestSourceJob::dispatch($source->id);
                } elseif (filled($source->raw_text)) {
                    ExtractFactsJob::dispatch($source->id);
                }
            }

            if ($includeWebSearch) {
                RunWebSearchJob::dispatch($business->id);
            }

            return;
        }

        $this->processCollectionSync($business, collect($sources), $includeWebSearch);
    }

    /**
     * Synchronously process all pending sources (and unextracted sources) for a business.
     */
    public function processPendingNow(Business $business): int
    {
        $pendingSources = $business->sources()
            ->where('fetch_status', Source::STATUS_PENDING)
            ->get();

        $includeWebSearch = ! $business->sources()->where('type', Source::TYPE_WEB_SEARCH)->exists()
            && $business->status !== Business::STATUS_DISAMBIGUATION;

        $processed = $pendingSources->count();
        $this->processCollectionSync($business, $pendingSources, $includeWebSearch);

        // Also extract any previously fetched sources that have no facts yet or had an extraction_error.
        $unextracted = $business->sources()
            ->whereIn('fetch_status', [Source::STATUS_OK, Source::STATUS_PARTIAL])
            ->whereNotNull('raw_text')
            ->get()
            ->filter(fn (Source $s) => $s->facts()->count() === 0 || ! empty($s->meta['extraction_error']))
            ->values();

        if ($unextracted->isNotEmpty()) {
            $this->extractBatchSafely($unextracted);
            $processed += $unextracted->count();
        }

        $this->reconciler->reconcile($business);

        return $processed;
    }

    /**
     * @param  Collection<int, Source>  $sources
     */
    private function processCollectionSync(Business $business, Collection $sources, bool $includeWebSearch): void
    {
        $pendingImages = $sources->filter(fn (Source $s) =>
            $s->fetch_status === Source::STATUS_PENDING
            && $s->type === Source::TYPE_FILE
            && in_array(strtolower((string) ($s->meta['extension'] ?? '')), ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)
        )->values();

        if ($pendingImages->isNotEmpty()) {
            $this->fileParser->parseImageBatch($pendingImages);
        }

        $otherPending = $sources->filter(fn (Source $s) =>
            $s->fetch_status === Source::STATUS_PENDING && ! $pendingImages->contains('id', $s->id)
        );

        foreach ($otherPending as $source) {
            try {
                $result = $source->type === Source::TYPE_FILE
                    ? $this->fileParser->parse($source)
                    : ($source->url !== null
                        ? $this->linkFetcher->fetch($source->url, $source->type)
                        : ['fetch_status' => Source::STATUS_FAILED, 'raw_text' => null, 'meta' => ['error' => 'Empty source']]);

                $source->update([
                    'fetch_status' => $result['fetch_status'],
                    'raw_text' => $result['raw_text'],
                    'meta' => array_merge($source->meta ?? [], $result['meta']),
                    'fetched_at' => now(),
                ]);

                if (in_array($result['fetch_status'], [Source::STATUS_BLOCKED, Source::STATUS_PARTIAL], true) && $source->url !== null) {
                    $this->ensureBlockedQuestion($business, $source, $result['meta']['reason'] ?? null);
                }
            } catch (\Throwable $e) {
                $source->update([
                    'fetch_status' => Source::STATUS_FAILED,
                    'meta' => array_merge($source->meta ?? [], ['error' => 'Ingestion failed: '.$e->getMessage()]),
                    'fetched_at' => now(),
                ]);
            }
        }

        if ($includeWebSearch) {
            RunWebSearchJob::dispatchSync($business->id);
        }

        // Batch-extract all text-bearing sources from this batch in ONE Gemini call.
        $freshIds = $sources->pluck('id')->all();
        $toExtract = $business->sources()
            ->whereIn('id', $freshIds)
            ->whereIn('fetch_status', [Source::STATUS_OK, Source::STATUS_PARTIAL])
            ->whereNotNull('raw_text')
            ->get()
            ->filter(fn (Source $s) => $s->facts()->count() === 0);

        $this->extractBatchSafely($toExtract);

        if ($business->fresh()->status !== Business::STATUS_DISAMBIGUATION) {
            $hasPending = $business->sources()->where('fetch_status', Source::STATUS_PENDING)->exists();
            if (! $hasPending) {
                $business->update(['status' => Business::STATUS_REVIEW]);
            }
        }

        $this->reconciler->reconcile($business);
    }

    /**
     * @param  Collection<int, Source>  $sources
     */
    private function extractBatchSafely(Collection $sources): void
    {
        if ($sources->isEmpty()) {
            return;
        }

        try {
            $this->extractor->extractFromBatch($sources);

            foreach ($sources as $source) {
                $meta = $source->meta ?? [];
                unset($meta['extraction_error']);
                $source->update(['meta' => $meta]);
            }
        } catch (AiException $e) {
            foreach ($sources as $source) {
                $meta = $source->meta ?? [];
                $meta['extraction_error'] = $e->getMessage();
                $source->update(['meta' => $meta]);
            }
        }
    }

    private function ensureBlockedQuestion(Business $business, Source $source, ?string $reason): void
    {
        $exists = $business->questions()
            ->where('type', \App\Models\Question::TYPE_BLOCKED_SOURCE)
            ->where('status', \App\Models\Question::STATUS_OPEN)
            ->get()
            ->contains(fn ($q) => ($q->payload['source_id'] ?? null) === $source->id);

        if (! $exists) {
            $business->questions()->create([
                'type' => \App\Models\Question::TYPE_BLOCKED_SOURCE,
                'status' => \App\Models\Question::STATUS_OPEN,
                'payload' => [
                    'source_id' => $source->id,
                    'source_type' => $source->type,
                    'url' => $source->url,
                    'reason' => $reason ?? 'This page could not be read automatically.',
                    'prompt' => "We couldn't read {$source->url} automatically. Please paste the bio, about text, hours, or key details from this page.",
                ],
            ]);
        }
    }
}
