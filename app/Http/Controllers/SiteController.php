<?php

namespace App\Http\Controllers;

use App\Exceptions\AiException;
use App\Models\Business;
use App\Models\Site;
use App\Models\SiteSection;
use App\Models\SiteVersion;
use App\Models\Source;
use App\Services\Generation\GenerationGuard;
use App\Services\Generation\SiteGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function generate(Request $request, Business $business, SiteGenerator $generator, GenerationGuard $guard): RedirectResponse
    {
        abort_unless($business->user_id === Auth::id(), 403);

        $readiness = $guard->evaluate($business);
        if (! $readiness['allowed']) {
            return redirect()
                ->route('businesses.facts', $business)
                ->with('error', implode(' ', $readiness['blockers']));
        }

        if ($readiness['incomplete_sources']->isNotEmpty() && ! $request->boolean('confirm_partial')) {
            $names = $readiness['incomplete_sources']
                ->map(fn (Source $s) => ($s->url ?? ($s->meta['original_name'] ?? $s->type))." ({$s->fetch_status})")
                ->implode(', ');

            return redirect()
                ->route('businesses.facts', $business)
                ->with('error', "Some sources are incomplete ({$names}). Please confirm generation with partial sources on the Fact Sheet.");
        }

        try {
            $generator->generate($business);

            return redirect()
                ->route('businesses.site.edit', $business)
                ->with('status', 'Website generated! Every section was checked against your confirmed facts.');
        } catch (AiException $e) {
            return redirect()
                ->route('businesses.facts', $business)
                ->with('error', $e->getMessage());
        }
    }

    public function edit(Business $business): View
    {
        abort_unless($business->user_id === Auth::id(), 403);

        $site = $business->site()->with(['sections', 'versions'])->firstOrFail();
        $uploadedImages = $business->sources()
            ->where('type', Source::TYPE_FILE)
            ->get()
            ->filter(fn (Source $s) => in_array($s->meta['extension'] ?? '', ['jpg', 'jpeg', 'png', 'webp'], true) && $s->path)
            ->values();

        return view('sites.edit', compact('business', 'site', 'uploadedImages'));
    }

    public function updateSection(Request $request, Business $business, SiteSection $section): RedirectResponse
    {
        $site = $business->site;
        abort_unless($business->user_id === Auth::id() && $site && $section->site_id === $site->id, 403);

        $validated = $request->validate([
            'heading' => ['nullable', 'string', 'max:250'],
            'subheading' => ['nullable', 'string', 'max:400'],
            'body' => ['nullable', 'string', 'max:5000'],
            'items_text' => ['nullable', 'string', 'max:5000'],
            'cta_text' => ['nullable', 'string', 'max:120'],
            'image_ids' => ['nullable', 'array'],
            'image_ids.*' => ['integer'],
            'visible' => ['nullable', 'boolean'],
            'locked' => ['nullable', 'boolean'],
        ]);

        $allowedImageIds = $business->sources()->pluck('id')->all();
        $selectedImageIds = array_values(array_intersect(
            array_map('intval', $validated['image_ids'] ?? []),
            $allowedImageIds
        ));

        $items = array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($validated['items_text'] ?? '')) ?: []),
            fn (string $line) => $line !== ''
        ));

        DB::transaction(function () use ($site, $section, $validated, $items, $selectedImageIds, $request): void {
            $section->update([
                'content' => [
                    'heading' => (string) ($validated['heading'] ?? ''),
                    'subheading' => (string) ($validated['subheading'] ?? ''),
                    'body' => (string) ($validated['body'] ?? ''),
                    'items' => $items,
                    'cta_text' => (string) ($validated['cta_text'] ?? ''),
                    'image_ids' => $selectedImageIds,
                ],
                'visible' => $request->boolean('visible'),
                'locked' => $request->boolean('locked'),
            ]);

            $site->load('sections');
            $site->versions()->create([
                'snapshot' => ['sections' => $site->sections->toArray()],
                'reason' => "Edited {$section->type} section",
            ]);
        });

        return redirect()
            ->route('businesses.site.edit', $business)
            ->with('status', ucfirst($section->type).' section saved.');
    }

    public function moveSection(Request $request, Business $business, SiteSection $section): RedirectResponse
    {
        $site = $business->site;
        abort_unless($business->user_id === Auth::id() && $site && $section->site_id === $site->id, 403);

        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];
        $sections = $site->sections()->get()->values();
        $index = $sections->search(fn (SiteSection $s) => $s->id === $section->id);

        if ($index !== false) {
            $swapIndex = $direction === 'up' ? $index - 1 : $index + 1;
            if (isset($sections[$swapIndex])) {
                $other = $sections[$swapIndex];
                $pos = $section->position;
                $section->update(['position' => $other->position]);
                $other->update(['position' => $pos]);

                $site->load('sections');
                $site->versions()->create([
                    'snapshot' => ['sections' => $site->sections->toArray()],
                    'reason' => "Reordered {$section->type} section",
                ]);
            }
        }

        return redirect()->route('businesses.site.edit', $business);
    }

    public function regenerateSection(
        Request $request,
        Business $business,
        SiteSection $section,
        SiteGenerator $generator,
    ): RedirectResponse {
        $site = $business->site;
        abort_unless($business->user_id === Auth::id() && $site && $section->site_id === $site->id, 403);

        if ($section->locked) {
            return redirect()
                ->route('businesses.site.edit', $business)
                ->with('error', 'Unlock this section before regenerating it.');
        }

        $validated = $request->validate([
            'instruction' => ['nullable', 'string', 'max:300'],
        ]);

        try {
            $generator->regenerateSection($section, $validated['instruction'] ?? null);

            return redirect()
                ->route('businesses.site.edit', $business)
                ->with('status', ucfirst($section->type).' section regenerated.');
        } catch (AiException $e) {
            return redirect()
                ->route('businesses.site.edit', $business)
                ->with('error', $e->getMessage());
        }
    }

    public function restoreVersion(Business $business, SiteVersion $version): RedirectResponse
    {
        $site = $business->site;
        abort_unless($business->user_id === Auth::id() && $site && $version->site_id === $site->id, 403);

        DB::transaction(function () use ($site, $version): void {
            $site->sections()->delete();

            foreach ($version->snapshot['sections'] ?? [] as $row) {
                $site->sections()->create([
                    'type' => $row['type'],
                    'content' => $row['content'] ?? [],
                    'fact_ids' => $row['fact_ids'] ?? [],
                    'position' => (int) ($row['position'] ?? 1),
                    'locked' => (bool) ($row['locked'] ?? false),
                    'visible' => (bool) ($row['visible'] ?? true),
                ]);
            }

            $site->load('sections');
            $site->versions()->create([
                'snapshot' => ['sections' => $site->sections->toArray()],
                'reason' => "Restored version #{$version->id}",
            ]);
        });

        return redirect()
            ->route('businesses.site.edit', $business)
            ->with('status', "Restored version #{$version->id}.");
    }

    public function updateSettings(Request $request, Business $business): RedirectResponse
    {
        $site = $business->site;
        abort_unless($business->user_id === Auth::id() && $site, 403);

        $request->merge(['slug' => Str::slug((string) $request->input('slug'))]);

        $validated = $request->validate([
            'slug' => ['required', 'string', 'max:120', Rule::unique('sites', 'slug')->ignore($site->id)],
            'palette' => ['required', 'in:indigo,emerald,amber,slate,teal,rose'],
            'is_demo' => ['nullable', 'boolean'],
            'noindex' => ['nullable', 'boolean'],
        ]);

        $site->update([
            'slug' => $validated['slug'],
            'theme' => array_merge($site->theme ?? [], ['palette' => $validated['palette']]),
            'is_demo' => $request->boolean('is_demo'),
            'noindex' => $request->boolean('noindex'),
        ]);

        return redirect()
            ->route('businesses.site.edit', $business)
            ->with('status', 'Site settings updated.');
    }

    public function publish(Business $business): RedirectResponse
    {
        $site = $business->site;
        abort_unless($business->user_id === Auth::id() && $site, 403);

        $site->update([
            'status' => Site::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        return redirect()
            ->route('businesses.site.edit', $business)
            ->with('status', 'Site published at '.route('public.site', $site->slug));
    }

    public function unpublish(Business $business): RedirectResponse
    {
        $site = $business->site;
        abort_unless($business->user_id === Auth::id() && $site, 403);

        $site->update([
            'status' => Site::STATUS_DRAFT,
        ]);

        return redirect()
            ->route('businesses.site.edit', $business)
            ->with('status', 'Site unpublished and reverted to draft.');
    }
}
