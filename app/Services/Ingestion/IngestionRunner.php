<?php

namespace App\Services\Ingestion;

use App\Jobs\ExtractFactsJob;
use App\Jobs\IngestSourceJob;
use App\Jobs\RunWebSearchJob;
use App\Models\Business;
use App\Models\Source;
use App\Services\Facts\FactReconciler;

class IngestionRunner
{
    public function __construct(
        private readonly FactReconciler $reconciler,
    ) {}

    /**
     * Dispatch or synchronously run ingestion/extraction for newly registered sources.
     *
     * @param  array<int, Source>  $sources
     */
    public function runForSources(Business $business, array $sources, bool $includeWebSearch = false): void
    {
        $sync = config('ai.ingestion_mode', 'sync') === 'sync';

        foreach ($sources as $source) {
            if ($source->fetch_status === Source::STATUS_PENDING) {
                $sync
                    ? IngestSourceJob::dispatchSync($source->id)
                    : IngestSourceJob::dispatch($source->id);
            } elseif (filled($source->raw_text)) {
                $sync
                    ? ExtractFactsJob::dispatchSync($source->id)
                    : ExtractFactsJob::dispatch($source->id);
            }
        }

        if ($includeWebSearch) {
            $sync
                ? RunWebSearchJob::dispatchSync($business->id)
                : RunWebSearchJob::dispatch($business->id);
        }

        if ($sync) {
            $this->reconciler->reconcile($business);
        }
    }

    /**
     * Synchronously process all pending sources (and unextracted sources) for a business.
     */
    public function processPendingNow(Business $business): int
    {
        $processed = 0;

        $pendingSources = $business->sources()
            ->where('fetch_status', Source::STATUS_PENDING)
            ->get();

        foreach ($pendingSources as $source) {
            IngestSourceJob::dispatchSync($source->id);
            $processed++;
        }

        // Also run web search if it hasn't been stored yet and business isn't in disambiguation.
        $hasWebSearch = $business->sources()->where('type', Source::TYPE_WEB_SEARCH)->exists();
        if (! $hasWebSearch && $business->status !== Business::STATUS_DISAMBIGUATION) {
            RunWebSearchJob::dispatchSync($business->id);
        }

        // Extract facts for any ready sources that don't have facts yet or had an extraction error.
        $readySources = $business->sources()
            ->whereIn('fetch_status', [Source::STATUS_OK, Source::STATUS_PARTIAL])
            ->whereNotNull('raw_text')
            ->get();

        foreach ($readySources as $source) {
            if ($source->facts()->count() === 0 || ! empty($source->meta['extraction_error'])) {
                ExtractFactsJob::dispatchSync($source->id);
                $processed++;
            }
        }

        $this->reconciler->reconcile($business);

        return $processed;
    }
}
