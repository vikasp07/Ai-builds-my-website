<?php

namespace App\Services\Generation;

use App\DTOs\ValidationResult;
use App\Models\Fact;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class PostGenerationValidator
{
    /**
     * Scan generated section content for factual claims (phones, emails, URLs, prices, years)
     * and verify each exists in the business's confirmed facts.
     *
     * @param  array<string, mixed>  $content
     * @param  Collection<int, Fact>  $confirmedFacts
     */
    public function validate(array $content, Collection $confirmedFacts, string $sectionType = 'unknown'): ValidationResult
    {
        $corpus = $this->buildFactCorpus($confirmedFacts);
        $corpusDigits = preg_replace('/\D+/', '', $corpus) ?? '';
        $text = $this->flattenStrings($content);

        $violations = [];

        // 1. Emails
        if (preg_match_all('/[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}/', $text, $matches)) {
            foreach ($matches[0] as $email) {
                if (! str_contains(mb_strtolower($corpus), mb_strtolower($email))) {
                    $violations[] = "Unverified email: {$email}";
                }
            }
        }

        // 2. URLs
        if (preg_match_all('/https?:\/\/[^\s"\'<>]+/i', $text, $matches)) {
            foreach ($matches[0] as $url) {
                $cleanUrl = rtrim($url, '.,;)');
                if (! str_contains(mb_strtolower($corpus), mb_strtolower($cleanUrl))) {
                    $violations[] = "Unverified URL: {$cleanUrl}";
                }
            }
        }

        // 3. Phone numbers (7+ digits with separators)
        if (preg_match_all('/(?:\+?\d[\d\s().\-]{6,}\d)/', $text, $matches)) {
            foreach ($matches[0] as $phone) {
                $digits = preg_replace('/\D+/', '', $phone) ?? '';
                if (strlen($digits) >= 7 && ! str_contains($corpusDigits, $digits)) {
                    $violations[] = "Unverified phone number: {$phone}";
                }
            }
        }

        // 4. Currency prices ($12, $12.50, €20, £15)
        if (preg_match_all('/[$€£]\s?\d+(?:[.,]\d{1,2})?/', $text, $matches)) {
            foreach ($matches[0] as $price) {
                $normalizedPrice = preg_replace('/\s+/', '', $price) ?? $price;
                $normalizedCorpus = preg_replace('/\s+/', '', $corpus) ?? $corpus;
                if (! str_contains($normalizedCorpus, $normalizedPrice)) {
                    $violations[] = "Unverified price: {$price}";
                }
            }
        }

        // 5. Four-digit years (1900-2099) or "X years" claims
        if (preg_match_all('/\b(19\d{2}|20\d{2})\b|\b\d+\+?\s+years?\b/i', $text, $matches)) {
            foreach ($matches[0] as $claim) {
                if (! str_contains(mb_strtolower($corpus), mb_strtolower($claim))) {
                    $violations[] = "Unverified numeric/year claim: {$claim}";
                }
            }
        }

        $violations = array_values(array_unique($violations));
        $passed = $violations === [];

        if ($passed) {
            Log::info('PostGenerationValidator passed', ['section' => $sectionType]);
        } else {
            Log::warning('PostGenerationValidator detected unverified claims', [
                'section' => $sectionType,
                'violations' => $violations,
            ]);
        }

        return new ValidationResult($passed, $violations);
    }

    /**
     * @param  Collection<int, Fact>  $facts
     */
    private function buildFactCorpus(Collection $facts): string
    {
        return $facts->map(function (Fact $fact): string {
            $val = $fact->value;
            if (is_array($val)) {
                return $this->flattenStrings($val).' '.($fact->snippet ?? '');
            }

            return (string) $val.' '.($fact->snippet ?? '');
        })->implode("\n");
    }

    /**
     * @param  array<mixed>  $data
     */
    private function flattenStrings(array $data): string
    {
        $parts = [];
        array_walk_recursive($data, function ($item, $key) use (&$parts) {
            if ($key === '_validation_warnings') {
                return;
            }
            if (is_string($item) || is_numeric($item)) {
                $parts[] = (string) $item;
            }
        });

        return implode("\n", $parts);
    }
}
