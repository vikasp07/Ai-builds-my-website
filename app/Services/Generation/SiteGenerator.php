<?php

namespace App\Services\Generation;

use App\Contracts\AiClient;
use App\Models\Business;
use App\Models\Fact;
use App\Models\Site;
use App\Models\SiteSection;
use App\Models\Source;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class SiteGenerator
{
    public function __construct(
        private readonly AiClient $aiClient,
        private readonly PostGenerationValidator $validator,
        private readonly GenerationGuard $guard,
    ) {}

    public function generate(Business $business): Site
    {
        $readiness = $this->guard->evaluate($business);
        if (! $readiness['allowed']) {
            throw new RuntimeException(implode(' ', $readiness['blockers']));
        }

        $confirmedFacts = $business->facts()
            ->whereIn('status', [Fact::STATUS_CONFIRMED, Fact::STATUS_USER_PROVIDED])
            ->get();

        $factsPayload = $confirmedFacts->map(fn (Fact $f) => [
            'id' => $f->id,
            'key' => $f->key,
            'value' => $f->value['value'] ?? $f->value,
        ])->values()->all();

        $hasTestimonials = $confirmedFacts->contains('key', 'testimonials');
        $imageIds = $business->sources()
            ->where('type', Source::TYPE_FILE)
            ->get()
            ->filter(fn (Source $s) => in_array($s->meta['extension'] ?? '', ['jpg', 'jpeg', 'png', 'webp'], true))
            ->pluck('id')
            ->values()
            ->all();

        $systemPrompt = $this->buildSystemPrompt($hasTestimonials, $imageIds !== []);
        $userPrompt = "Business: {$business->name} ({$business->city})\nConfirmed facts JSON:\n".json_encode($factsPayload, JSON_PRETTY_PRINT);

        $response = $this->aiClient->generateJson($systemPrompt, $userPrompt, $this->siteSchema());
        $sectionsData = is_array($response['sections'] ?? null) ? $response['sections'] : [];

        return DB::transaction(function () use ($business, $confirmedFacts, $sectionsData): Site {
            $site = $business->site ?? Site::create([
                'business_id' => $business->id,
                'slug' => $this->uniqueSlug($business->name.' '.$business->city),
                'status' => Site::STATUS_DRAFT,
                'theme' => ['palette' => 'indigo'],
                'is_demo' => false,
                'noindex' => true,
            ]);

            // Remove only unlocked sections; preserve user-locked sections.
            $site->sections()->where('locked', false)->delete();
            $lockedTypes = $site->sections()->where('locked', true)->pluck('type')->all();

            $position = (int) $site->sections()->max('position');
            foreach ($sectionsData as $sectionData) {
                if (! is_array($sectionData)) {
                    continue;
                }

                $type = (string) ($sectionData['type'] ?? '');
                if ($type === '' || in_array($type, $lockedTypes, true)) {
                    continue;
                }

                if ($type === 'testimonials' && ! $confirmedFacts->contains('key', 'testimonials')) {
                    continue;
                }

                $content = $this->normalizeSectionContent($sectionData);
                if ($type === 'gallery' && $imageIds !== []) {
                    $content['image_ids'] = $imageIds;
                }
                $validation = $this->validator->validate($content, $confirmedFacts, $type);

                if (! $validation->passed) {
                    $content = $this->attemptSectionRepair($type, $content, $validation->violations, $confirmedFacts);
                }

                $position++;
                SiteSection::create([
                    'site_id' => $site->id,
                    'type' => $type,
                    'content' => $content,
                    'fact_ids' => array_values(array_map('intval', $sectionData['fact_ids'] ?? [])),
                    'position' => $position,
                    'locked' => false,
                    'visible' => true,
                ]);
            }

            $site->load('sections');
            $site->versions()->create([
                'snapshot' => ['sections' => $site->sections->toArray()],
                'reason' => 'AI site generation',
            ]);

            $business->update(['status' => Business::STATUS_READY]);

            return $site;
        });
    }

    public function regenerateSection(SiteSection $section, ?string $instruction = null): SiteSection
    {
        if ($section->locked) {
            throw new RuntimeException('This section is locked and cannot be regenerated.');
        }

        $site = $section->site()->with('business')->firstOrFail();
        $business = $site->business;

        $confirmedFacts = $business->facts()
            ->whereIn('status', [Fact::STATUS_CONFIRMED, Fact::STATUS_USER_PROVIDED])
            ->get();

        $factsPayload = $confirmedFacts->map(fn (Fact $f) => [
            'id' => $f->id,
            'key' => $f->key,
            'value' => $f->value['value'] ?? $f->value,
        ])->values()->all();

        $instructionLine = filled($instruction)
            ? "User style instruction: {$instruction}\n"
            : '';

        $systemPrompt = 'Regenerate ONLY the requested website section using strictly the confirmed facts provided. NEVER invent numbers, prices, contact info, years, awards, or claims.';
        $userPrompt = "Section type: {$section->type}\n{$instructionLine}Current content: ".json_encode($section->content)."\nConfirmed facts: ".json_encode($factsPayload);

        $response = $this->aiClient->generateJson($systemPrompt, $userPrompt, $this->singleSectionSchema());
        $content = $this->normalizeSectionContent($response);
        $validation = $this->validator->validate($content, $confirmedFacts, $section->type);

        if (! $validation->passed) {
            $content = $this->attemptSectionRepair($section->type, $content, $validation->violations, $confirmedFacts);
        }

        return DB::transaction(function () use ($site, $section, $response, $content): SiteSection {
            $section->update([
                'content' => $content,
                'fact_ids' => array_values(array_map('intval', $response['fact_ids'] ?? $section->fact_ids ?? [])),
            ]);

            $site->load('sections');
            $site->versions()->create([
                'snapshot' => ['sections' => $site->sections->toArray()],
                'reason' => "Regenerated {$section->type} section",
            ]);

            return $section->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $content
     * @param  array<int, string>  $violations
     * @param  Collection<int, Fact>  $confirmedFacts
     * @return array<string, mixed>
     */
    private function attemptSectionRepair(
        string $type,
        array $content,
        array $violations,
        Collection $confirmedFacts,
    ): array {
        $factsJson = json_encode($confirmedFacts->map(fn (Fact $f) => [
            'id' => $f->id,
            'key' => $f->key,
            'value' => $f->value['value'] ?? $f->value,
        ])->values()->all());

        $repairPrompt = "The '{$type}' section contained unverified claims:\n- "
            .implode("\n- ", $violations)
            ."\n\nRewrite ONLY this section using strictly the confirmed facts below, removing every unverified claim.\nConfirmed facts: {$factsJson}\nPrevious section: ".json_encode($content);

        try {
            $repaired = $this->aiClient->generateJson(
                systemPrompt: 'Fix the website section by removing all unverified claims. Use ONLY confirmed facts.',
                userPrompt: $repairPrompt,
                responseSchema: $this->singleSectionSchema(),
            );

            $repairedContent = $this->normalizeSectionContent($repaired);
            $recheck = $this->validator->validate($repairedContent, $confirmedFacts, $type);

            if ($recheck->passed) {
                return $repairedContent;
            }

            $repairedContent['_validation_warnings'] = $recheck->violations;

            return $repairedContent;
        } catch (\Throwable) {
            $content['_validation_warnings'] = $violations;

            return $content;
        }
    }

    private function buildSystemPrompt(bool $hasTestimonials, bool $hasImages): string
    {
        $testimonialRule = $hasTestimonials
            ? 'Include a "testimonials" section using ONLY the exact real testimonials from the confirmed facts.'
            : 'Do NOT include a "testimonials" section because no real testimonials were provided.';

        $galleryRule = $hasImages
            ? 'You may include a "gallery" section referencing the uploaded photos.'
            : 'Do NOT invent a gallery section with fake photos.';

        return <<<PROMPT
You are a website copywriter that strictly obeys the GOLDEN RULE: NEVER INVENT FACTS.
Generate website sections using ONLY the confirmed facts provided.
- NEVER invent phone numbers, emails, addresses, prices, hours, years in business, awards, or statistics.
- NEVER use placeholder text or lorem ipsum.
- {$testimonialRule}
- {$galleryRule}
- Omit any section if there are no confirmed facts for it.
- For each section, list the integer IDs of the confirmed facts used in "fact_ids".
PROMPT;
    }

    /**
     * @param  array<string, mixed>  $sectionData
     * @return array<string, mixed>
     */
    private function normalizeSectionContent(array $sectionData): array
    {
        return [
            'heading' => (string) ($sectionData['heading'] ?? ''),
            'subheading' => (string) ($sectionData['subheading'] ?? ''),
            'body' => (string) ($sectionData['body'] ?? ''),
            'items' => is_array($sectionData['items'] ?? null) ? array_values($sectionData['items']) : [],
            'cta_text' => (string) ($sectionData['cta_text'] ?? ''),
        ];
    }

    private function uniqueSlug(string $base): string
    {
        $slug = Str::slug($base) ?: 'business-site';
        $candidate = $slug;
        $counter = 2;

        while (Site::where('slug', $candidate)->exists()) {
            $candidate = "{$slug}-{$counter}";
            $counter++;
        }

        return $candidate;
    }

    /**
     * @return array<string, mixed>
     */
    private function siteSchema(): array
    {
        return [
            'type' => 'OBJECT',
            'properties' => [
                'sections' => [
                    'type' => 'ARRAY',
                    'items' => $this->singleSectionSchema(),
                ],
            ],
            'required' => ['sections'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function singleSectionSchema(): array
    {
        return [
            'type' => 'OBJECT',
            'properties' => [
                'type' => ['type' => 'STRING'],
                'heading' => ['type' => 'STRING'],
                'subheading' => ['type' => 'STRING'],
                'body' => ['type' => 'STRING'],
                'items' => [
                    'type' => 'ARRAY',
                    'items' => ['type' => 'STRING'],
                ],
                'cta_text' => ['type' => 'STRING'],
                'fact_ids' => [
                    'type' => 'ARRAY',
                    'items' => ['type' => 'INTEGER'],
                ],
            ],
            'required' => ['type', 'heading', 'body', 'fact_ids'],
        ];
    }
}
