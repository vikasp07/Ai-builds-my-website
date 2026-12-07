<?php

namespace App\Jobs;

use App\Exceptions\AiException;
use App\Models\Source;
use App\Services\Facts\FactExtractor;
use App\Services\Facts\FactReconciler;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ExtractFactsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(
        public readonly int $sourceId,
    ) {}

    public function handle(FactExtractor $extractor, FactReconciler $reconciler): void
    {
        $source = Source::with('business')->find($this->sourceId);
        if (! $source || trim((string) $source->raw_text) === '') {
            return;
        }

        try {
            $extractor->extractFromSource($source);

            $meta = $source->meta ?? [];
            unset($meta['extraction_error']);
            $source->update(['meta' => $meta]);

            $reconciler->reconcile($source->business);
        } catch (AiException $e) {
            $meta = $source->meta ?? [];
            $meta['extraction_error'] = $e->getMessage();
            $source->update(['meta' => $meta]);
        }
    }
}
