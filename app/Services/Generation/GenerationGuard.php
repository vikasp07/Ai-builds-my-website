<?php

namespace App\Services\Generation;

use App\Models\Business;
use App\Models\Fact;
use App\Models\Question;
use App\Models\Source;
use Illuminate\Support\Collection;

class GenerationGuard
{
    /**
     * Evaluate whether a business has enough verified data to generate a website.
     *
     * @return array{
     *     allowed: bool,
     *     blockers: array<int, string>,
     *     incomplete_sources: Collection<int, Source>,
     *     missing_minimum_facts: array<int, string>
     * }
     */
    public function evaluate(Business $business): array
    {
        $blockers = [];

        $pendingCount = $business->sources()->where('fetch_status', Source::STATUS_PENDING)->count();
        if ($pendingCount > 0) {
            $blockers[] = "{$pendingCount} source(s) are still pending ingestion. Process them before generating.";
        }

        $blockingQuestions = $business->questions()
            ->where('status', Question::STATUS_OPEN)
            ->whereIn('type', [Question::TYPE_DISAMBIGUATION, Question::TYPE_CONFLICT])
            ->count();

        if ($blockingQuestions > 0) {
            $blockers[] = "Resolve {$blockingQuestions} open disambiguation or conflict question(s) before generating.";
        }

        $usableKeys = $business->facts()
            ->whereIn('status', [Fact::STATUS_CONFIRMED, Fact::STATUS_USER_PROVIDED])
            ->pluck('key')
            ->unique()
            ->all();

        $missingMinimum = [];
        if (! in_array('name', $usableKeys, true)) {
            $missingMinimum[] = 'business name';
        }
        if (! in_array('services', $usableKeys, true) && ! in_array('about', $usableKeys, true)) {
            $missingMinimum[] = 'what your business does (services or about)';
        }
        if (
            ! in_array('phone', $usableKeys, true)
            && ! in_array('email', $usableKeys, true)
            && ! in_array('website', $usableKeys, true)
            && ! in_array('address', $usableKeys, true)
        ) {
            $missingMinimum[] = 'at least one contact method (phone, email, website) or street address';
        }

        if ($missingMinimum !== []) {
            $blockers[] = 'Not enough confirmed facts to generate a truthful website. Missing: '.implode(', ', $missingMinimum).'.';
        }

        $incompleteSources = $business->sources()
            ->whereIn('fetch_status', [Source::STATUS_PARTIAL, Source::STATUS_BLOCKED, Source::STATUS_FAILED])
            ->get();

        return [
            'allowed' => $blockers === [],
            'blockers' => $blockers,
            'incomplete_sources' => $incompleteSources,
            'missing_minimum_facts' => $missingMinimum,
        ];
    }
}
