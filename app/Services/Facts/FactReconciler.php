<?php

namespace App\Services\Facts;

use App\Models\Business;
use App\Models\Fact;
use App\Models\Question;

class FactReconciler
{
    private const SINGLE_VALUE_KEYS = [
        'name',
        'city',
        'phone',
        'email',
        'address',
        'hours',
        'website',
        'years_in_business',
    ];

    public function reconcile(Business $business): void
    {
        $this->ensureBaselineIdentityFacts($business);
        $this->detectConflicts($business);
        $this->detectMissingInfo($business);
    }

    private function ensureBaselineIdentityFacts(Business $business): void
    {
        if (! $business->facts()->where('key', 'name')->where('status', '!=', Fact::STATUS_REJECTED)->exists()) {
            $business->facts()->create([
                'key' => 'name',
                'value' => ['value' => $business->name],
                'snippet' => 'Provided at intake',
                'confidence' => 1.0,
                'status' => Fact::STATUS_USER_PROVIDED,
            ]);
        }

        if (! $business->facts()->where('key', 'city')->where('status', '!=', Fact::STATUS_REJECTED)->exists()) {
            $business->facts()->create([
                'key' => 'city',
                'value' => ['value' => $business->city],
                'snippet' => 'Provided at intake',
                'confidence' => 1.0,
                'status' => Fact::STATUS_USER_PROVIDED,
            ]);
        }
    }

    private function detectConflicts(Business $business): void
    {
        $facts = $business->facts()
            ->with('source')
            ->where('status', '!=', Fact::STATUS_REJECTED)
            ->get()
            ->groupBy('key');

        foreach ($facts as $key => $group) {
            if (! in_array($key, self::SINGLE_VALUE_KEYS, true)) {
                // Multi-value keys (services, prices, awards, testimonials, etc.) can be auto-confirmed if pending.
                $group->where('status', Fact::STATUS_PENDING)->each(fn (Fact $f) => $f->update(['status' => Fact::STATUS_CONFIRMED]));
                continue;
            }

            // If a user_provided fact exists and no pending/conflict facts disagree, nothing to do.
            $active = $group->filter(fn (Fact $f) => $f->status !== Fact::STATUS_REJECTED);
            $distinctValues = $active
                ->map(fn (Fact $f) => $this->normalizeValue($f->value))
                ->filter(fn (string $v) => $v !== '')
                ->unique()
                ->values();

            if ($distinctValues->count() <= 1) {
                $active->where('status', Fact::STATUS_PENDING)->each(fn (Fact $f) => $f->update(['status' => Fact::STATUS_CONFIRMED]));
                $this->closeOpenConflictForKey($business, (string) $key);
                continue;
            }

            // Multiple distinct values detected -> mark as conflict & open a conflict question.
            $active->each(function (Fact $f) {
                if ($f->status !== Fact::STATUS_USER_PROVIDED) {
                    $f->update(['status' => Fact::STATUS_CONFLICT]);
                }
            });

            $alreadyOpen = $business->questions()
                ->where('type', Question::TYPE_CONFLICT)
                ->where('status', Question::STATUS_OPEN)
                ->get()
                ->contains(fn (Question $q) => ($q->payload['key'] ?? null) === $key);

            if (! $alreadyOpen) {
                $options = $active->map(fn (Fact $f) => [
                    'fact_id' => $f->id,
                    'value' => $this->displayValue($f->value),
                    'snippet' => $f->snippet,
                    'source_label' => $f->source?->url
                        ?? ($f->source?->meta['original_name'] ?? $f->source?->type ?? 'Manual input'),
                ])->values()->all();

                $business->questions()->create([
                    'type' => Question::TYPE_CONFLICT,
                    'status' => Question::STATUS_OPEN,
                    'payload' => [
                        'key' => $key,
                        'prompt' => "Sources disagree on \"{$key}\". Which value is correct?",
                        'options' => $options,
                    ],
                ]);
            }
        }
    }

    private function detectMissingInfo(Business $business): void
    {
        $usableKeys = $business->facts()
            ->whereIn('status', [Fact::STATUS_CONFIRMED, Fact::STATUS_USER_PROVIDED])
            ->pluck('key')
            ->unique()
            ->all();

        $requiredChecks = [
            [
                'key' => 'services',
                'satisfied' => in_array('services', $usableKeys, true) || in_array('about', $usableKeys, true),
                'prompt' => 'What services or products does your business offer?',
            ],
            [
                'key' => 'phone',
                'satisfied' => in_array('phone', $usableKeys, true) || in_array('email', $usableKeys, true),
                'prompt' => 'What phone number or email should customers use to contact you?',
            ],
            [
                'key' => 'address',
                'satisfied' => in_array('address', $usableKeys, true),
                'prompt' => 'What is your street address or service area?',
            ],
        ];

        $openMissing = $business->questions()
            ->where('type', Question::TYPE_MISSING)
            ->where('status', Question::STATUS_OPEN)
            ->get();

        foreach ($requiredChecks as $check) {
            $existing = $openMissing->first(fn (Question $q) => ($q->payload['key'] ?? null) === $check['key']);

            if ($check['satisfied']) {
                if ($existing) {
                    $existing->update([
                        'status' => Question::STATUS_ANSWERED,
                        'answer' => ['auto_resolved' => true],
                    ]);
                }
                continue;
            }

            if (! $existing) {
                $business->questions()->create([
                    'type' => Question::TYPE_MISSING,
                    'status' => Question::STATUS_OPEN,
                    'payload' => [
                        'key' => $check['key'],
                        'prompt' => $check['prompt'],
                    ],
                ]);
            }
        }
    }

    private function closeOpenConflictForKey(Business $business, string $key): void
    {
        $business->questions()
            ->where('type', Question::TYPE_CONFLICT)
            ->where('status', Question::STATUS_OPEN)
            ->get()
            ->filter(fn (Question $q) => ($q->payload['key'] ?? null) === $key)
            ->each(fn (Question $q) => $q->update([
                'status' => Question::STATUS_ANSWERED,
                'answer' => ['auto_resolved' => true],
            ]));
    }

    private function normalizeValue(mixed $value): string
    {
        $str = $this->displayValue($value);

        return mb_strtolower(preg_replace('/\s+/', ' ', trim($str)) ?? '');
    }

    private function displayValue(mixed $value): string
    {
        if (is_array($value)) {
            if (isset($value['value'])) {
                return (string) $value['value'];
            }
            if (isset($value['items']) && is_array($value['items'])) {
                return implode(', ', $value['items']);
            }

            return json_encode($value) ?: '';
        }

        return (string) $value;
    }
}
