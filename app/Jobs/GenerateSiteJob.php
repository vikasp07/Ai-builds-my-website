<?php

namespace App\Jobs;

use App\Models\Business;
use App\Services\Generation\SiteGenerator;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class GenerateSiteJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(
        public readonly int $businessId,
    ) {}

    public function handle(SiteGenerator $generator): void
    {
        $business = Business::find($this->businessId);
        if (! $business || $business->hasBlockingQuestions()) {
            return;
        }

        try {
            $generator->generate($business);
        } catch (Throwable $e) {
            $business->update(['status' => Business::STATUS_REVIEW]);
            throw $e;
        }
    }
}
